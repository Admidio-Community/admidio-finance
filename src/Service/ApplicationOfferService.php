<?php
/**
 ***********************************************************************************************
 * What somebody can choose in the application for membership
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Database;
use Admidio\Infrastructure\Exception;
use Admidio\Infrastructure\Language;
use Admidio\Roles\Entity\Role;
use AdmidioPlugin\Finance\Association\Association;
use AdmidioPlugin\Finance\Association\Level;
use AdmidioPlugin\Finance\Association\Membership;
use AdmidioPlugin\Finance\Calculation\Options;
use AdmidioPlugin\Finance\Calculation\Tariff;
use AdmidioPlugin\Finance\Presenter\Money;

/**
 * Offers tariffs and levels of associations to DeclarationOfMembership and enters what the club has confirmed.
 */
final class ApplicationOfferService
{
    /** ID of the group with the tariffs. The groups of the associations have their UUID. */
    public const CLUB = 'club';

    private readonly TariffService $tariffs;
    private readonly AssociationService $associations;

    /**
     * @param Database $db The database, normally the global $gDb.
     * @param int $organizationId The organization that gets the application.
     * @param bool $withAssociations False if the club has turned off the associations.
     */
    public function __construct(private readonly Database $db, private readonly int $organizationId, private readonly bool $withAssociations = true)
    {
        $this->tariffs = new TariffService($db, $organizationId);
        $this->associations = new AssociationService($db, $organizationId);
    }

    /**
     * Read everything that can be chosen. All texts are plain.
     * @return array<int,array<string,mixed>> Returns one array per group with the values id, title, text, required,
     *         consent, related_title, number_label, number_required and options. An option has the values name, price,
     *         text, age_from, age_to, age_date (the day on which the age counts), related (needs another person) and proof by its UUID.
     * @param Options|null $options The rules of the calculation, null if the age counts today.
     * @throws Exception
     */
    public function getGroups(?Options $options = null): array
    {
        global $gL10n;

        // the fee is calculated with this day, so the application has to use it as well
        $ageDate = $options === null || $options->keyDate === Options::KEY_DATE_BIRTHDAY ? DATE_NOW : $options->ageDate()->format('Y-m-d');
        $groups = array();
        $offers = $this->getOffers();
        if ($offers !== array()) {
            $groups[] = array(
                'id' => self::CLUB,
                'title' => $gL10n->get('PLG_FINANCE_OFFER_CLUB'),
                'text' => '',
                'required' => true,
                'consent' => false,
                'related_title' => $gL10n->get('PLG_FINANCE_OFFER_PAID_BY'),
                'number_label' => $gL10n->get('PLG_FINANCE_FIELD_MEMBERNUMBER'),
                // parents and children often apply together, then there is no number yet
                'number_required' => false,
                'options' => array_map(static fn (array $offer): array => array(
                    'name' => $offer['name'],
                    'price' => self::describePrice($offer['tariff'], $offer['isPaidByOther']),
                    'text' => '',
                    'age_from' => $offer['tariff']->ageFrom,
                    'age_to' => $offer['tariff']->ageTo,
                    'age_date' => $ageDate,
                    'related' => $offer['isPaidByOther'],
                    'proof' => false
                ), $offers)
            );
        }
        foreach ($this->withAssociations ? $this->associations->getAll() : array() as $association) {
            $levels = array_filter($association->levels, static fn (Level $level): bool => $level->isOffered);
            if ($levels !== array()) {
                $groups[] = self::describeAssociation($association, $levels);
            }
        }

        return $groups;
    }

    /**
     * @return bool Returns true if the application offers at least one tariff.
     * @throws Exception
     */
    public function hasTariffs(): bool
    {
        return $this->getOffers() !== array();
    }

    /**
     * Start the role of the tariff that the club has confirmed.
     * @param int $userId ID of the accepted person.
     * @param int $roleId ID of the role the person has already got.
     * @param string $option ID of the option in getGroups().
     * @param bool $hasPayer Whether a payer was selected.
     * @return void
     * @throws Exception if the tariff is not offered any more or the payer is missing
     */
    public function applyTariff(int $userId, int $roleId, string $option, bool $hasPayer): void
    {
        ['tariff' => $tariff, 'isPaidByOther' => $isPaidByOther] = $this->getOffers()[$option] ?? throw new Exception('PLG_FINANCE_INVALID_SELECTION');
        if ($isPaidByOther && !$hasPayer) {
            throw new Exception('PLG_FINANCE_OFFER_PAYER_MISSING');
        }
        if ($tariff->roleId !== $roleId) {
            (new Role($this->db, (int)$tariff->roleId))->startMembership($userId);
        }
    }

    /**
     * Enter the levels of associations that the club has confirmed.
     * @param int $userId ID of the accepted person, who already has a role of the club.
     * @param string $begin The first day in the association.
     * @param array<string,array<string,mixed>> $choices The values option, last_name, first_name, number, proven,
     *        consent_date and consent_text by UUID of the association.
     * @return void
     * @throws Exception if an association or level does not exist any more
     */
    public function applyAssociations(int $userId, string $begin, array $choices): void
    {
        unset($choices[self::CLUB]);
        if (!$this->withAssociations) {
            return;
        }
        // whoever may accept applications may enter this for the accepted person
        $service = new AssociationMemberService($this->db, $this->associations, new MemberService($this->db, $this->organizationId), true);
        foreach ($choices as $uuid => $choice) {
            $association = $this->associations->get((string)$uuid);
            $old = $service->getMemberships($association)[$userId] ?? null;
            $service->save($association, $userId, array(
                'level' => (string)($choice['option'] ?? ''),
                'number' => $old->number ?? '',
                'begin' => $old instanceof Membership && $old->isCurrent(DATE_NOW) ? $old->begin : $begin,
                'main_last_name' => $choice['last_name'] ?? '',
                'main_first_name' => $choice['first_name'] ?? '',
                'main_number' => $choice['number'] ?? '',
                'proven' => !empty($choice['proven']) ? '1' : '',
                'consent' => $choice['consent_date'] ?? '',
                'consent_text' => mb_substr((string)($choice['consent_text'] ?? ''), 0, 1000)
            ));
        }
    }

    /**
     * Read the offered tariffs. A role may have got more rights after the tariff was saved. A tariff for whoever pays and
     * for the other people of the family is offered twice. If both pay the same, for example young people, the names tell
     * whether the family is in the club, because children rarely pay themselves.
     * @return array<string,array{tariff:Tariff,name:string,isPaidByOther:bool}> Returns the offers by UUID of the tariff with
     *         the kind of the offer, so that an application never changes its meaning together with the tariff.
     * @throws Exception
     */
    private function getOffers(): array
    {
        global $gL10n;

        $year = (int)substr(DATE_NOW, 0, 4);
        $all = $this->tariffs->getTariffs();
        $offers = array();
        foreach ($this->tariffs->getRows() as $id => $row) {
            $tariff = $all[$id];
            if ($tariff->offer !== '' && $tariff->roleId !== null && $row['rol_valid'] && $tariff->isValidIn($year) && !$this->tariffs->hasRights($tariff->roleId)) {
                $isBoth = $tariff->offer === Tariff::OFFER_BOTH;
                $names = self::describePrice($tariff, false) !== self::describePrice($tariff, true)
                    ? array('PLG_FINANCE_OFFER_NAME_SELF', 'PLG_FINANCE_OFFER_NAME_PAYER')
                    : array('PLG_FINANCE_OFFER_NAME_ALONE', 'PLG_FINANCE_OFFER_NAME_FAMILY');
                foreach ($isBoth ? array(Tariff::OFFER_SELF, Tariff::OFFER_PAYER) : array($tariff->offer) as $kind) {
                    $isPaidByOther = $kind === Tariff::OFFER_PAYER;
                    $offers[$row['ftr_uuid'] . '-' . $kind] = array(
                        'tariff' => $tariff,
                        'name' => $isBoth ? $gL10n->get($names[(int)$isPaidByOther], array($tariff->name)) : $tariff->name,
                        'isPaidByOther' => $isPaidByOther
                    );
                }
            }
        }

        // most people pay themselves, so these tariffs are the first ones; both offers of one tariff stay together
        $order = array(Tariff::OFFER_SELF => 0, Tariff::OFFER_BOTH => 1, Tariff::OFFER_PAYER => 2);
        uasort($offers, static fn (array $first, array $second): int => $order[$first['tariff']->offer] <=> $order[$second['tariff']->offer]);

        return $offers;
    }

    /**
     * @param Tariff $tariff An offered tariff.
     * @param bool $isPaidByOther Whether somebody else pays for the person.
     * @return string Returns the amount with its period. It is empty if the amount depends on more than the choice.
     */
    private static function describePrice(Tariff $tariff, bool $isPaidByOther): string
    {
        $amounts = array();
        if ($tariff->type === Tariff::TYPE_FIXED) {
            $amounts = array($tariff->amount);
        } elseif ($tariff->type === Tariff::TYPE_TIERS) {
            // the first place belongs to the payer, everybody who applies as a member of the family has a later one
            $amounts = array_values(array_unique($isPaidByOther && count($tariff->tiers) > 1 ? array_slice($tariff->tiers, 1) : array_slice($tariff->tiers, 0, 1)));
        }

        return count($amounts) === 1 ? Money::format($amounts[0]) . ' ' . mb_strtolower(Role::getCostPeriods()[$tariff->period] ?? '') : '';
    }

    /**
     * @param Association $association An association.
     * @param array<int,Level> $levels Its levels that are offered.
     * @return array<string,mixed> Returns the group for getGroups().
     */
    private static function describeAssociation(Association $association, array $levels): array
    {
        global $gL10n, $gProfileFields;

        $text = $association->text !== '' ? $association->text
            : $gL10n->get($association->isCollected ? 'PLG_FINANCE_OFFER_ASSOCIATION_TEXT' : 'PLG_FINANCE_OFFER_CONSENT_TEXT', array($association->name));
        // the list of the fields follows as a sentence of its own
        $text = rtrim($text);
        $text .= preg_match('/[.!?:]$/', $text) === 1 ? '' : '.';
        // nobody can agree to something without knowing what is passed on
        $fields = array($gL10n->get('SYS_NAME'));
        foreach ($association->fields as $field) {
            if ($field === Association::FIELD_BEGIN) {
                $fields[] = $gL10n->get('PLG_FINANCE_MEMBER_BEGIN');
            } elseif ($field === Association::FIELD_MEMBERNUMBER) {
                $fields[] = $gL10n->get('PLG_FINANCE_FIELD_MEMBERNUMBER');
            } elseif ((int)$gProfileFields->getProperty($field, 'usf_id') > 0) {
                $fields[] = Language::translateIfTranslationStrId((string)$gProfileFields->getProperty($field, 'usf_name'));
            }
        }
        $options = array();
        foreach ($levels as $level) {
            $options[$level->uuid] = array(
                'name' => $level->name,
                'price' => $association->isCollected && $level->amount !== null ? Money::format($level->amount) . ' ' . mb_strtolower(Role::getCostPeriods()[1] ?? '') : '',
                'text' => $level->text,
                'age_from' => $level->ageFrom,
                'age_to' => $level->ageTo,
                'age_date' => DATE_NOW,
                'related' => $level->isMainRequired,
                'proof' => $level->isProofRequired
            );
        }

        return array(
            'id' => $association->uuid,
            'title' => $gL10n->get('PLG_FINANCE_OFFER_ASSOCIATION', array($association->name)),
            'text' => $text . ' ' . $gL10n->get('PLG_FINANCE_OFFER_FIELDS', array($association->getLabel(), implode(', ', $fields))),
            'required' => false,
            'consent' => !$association->isCollected,
            'related_title' => $gL10n->get('PLG_FINANCE_OFFER_MAIN', array($association->getLabel())),
            'number_label' => $gL10n->get('PLG_FINANCE_MEMBER_NUMBER', array($association->getLabel())),
            'number_required' => true,
            'options' => $options
        );
    }
}
