<?php
/**
 ***********************************************************************************************
 * Pages of the collections by direct debit
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Presenter;

use Admidio\Infrastructure\Exception;
use Admidio\Infrastructure\Plugins\Plugin;
use Admidio\UI\Presenter\PagePresenter;
use AdmidioPlugin\Finance\DirectDebit\Collection;
use AdmidioPlugin\Finance\DirectDebit\CollectionItem;
use AdmidioPlugin\Finance\DirectDebit\Iban;
use AdmidioPlugin\Finance\DirectDebit\PlanEntry;
use AdmidioPlugin\Finance\Export\Table;
use AdmidioPlugin\Finance\Service\BillingService;
use AdmidioPlugin\Finance\Service\CollectionService;
use AdmidioPlugin\Finance\Service\MemberService;
use AdmidioPlugin\Finance\Service\PrenotificationService;
use DateTimeImmutable;

/**
 * Builds the list of collections, the preparation of a new one and the page of a single collection.
 */
final class CollectionPresenter
{
    use PluginPages;

    /**
     * @param Plugin $plugin The plugin, for its addresses and templates.
     * @param CollectionService $collections The collections of the current organization.
     * @param BillingService $billing The stored fees, for the years.
     * @param MemberService $members For the names and the links to the accounts.
     * @param PrenotificationService $prenotifications Informs the payers.
     * @param bool $hasMembershipFee True if Mitgliedsbeitrag is installed, which could collect the same fees.
     */
    public function __construct(private readonly Plugin $plugin, private readonly CollectionService $collections, private readonly BillingService $billing, private readonly MemberService $members, private readonly PrenotificationService $prenotifications, private readonly bool $hasMembershipFee)
    {
    }

    /**
     * Create the list of all collections.
     * @param string $status "completed" or "discarded" after something was done.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createList(string $status = ''): PagePresenter
    {
        global $gL10n;

        $collections = $this->collections->getCollections();
        $page = $this->createPage('adm_finance_collections', $gL10n->get('PLG_FINANCE_COLLECTIONS'));
        $page->assignSmartyVariable('message', match ($status) {
            'completed' => $gL10n->get('PLG_FINANCE_COLLECTION_COMPLETED'),
            'discarded' => $gL10n->get('PLG_FINANCE_COLLECTION_DISCARDED'),
            default => ''
        });
        $years = array();
        foreach ($this->billing->getYears() as $year => $sum) {
            if ($sum['open'] > 0) {
                $years[] = array('year' => $year, 'open' => Money::format($sum['open']), 'url' => $this->url('collection_new', array('year' => $year)));
            }
        }
        $page->assignSmartyVariable('years', $years);
        $page->assignSmartyVariable('groups', array_filter(array(
            'running' => array_map($this->describe(...), array_values(array_filter($collections, static fn (Collection $collection): bool => !$collection->isCompleted()))),
            'completed' => array_map($this->describe(...), array_values(array_filter($collections, static fn (Collection $collection): bool => $collection->isCompleted())))
        )));
        $this->assignObstacles($page);
        $page->addTemplateFile('finance.collections.tpl');

        return $page;
    }

    /**
     * Create the page that shows who can be collected.
     * @param int $year The calendar year.
     * @param string $wish The wanted due date, empty for a suggestion.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createPreparation(int $year, string $wish): PagePresenter
    {
        global $gL10n, $gCurrentSession;

        $dueDate = CollectionService::getDueDate($wish, DATE_NOW);
        $plan = $this->collections->plan($year, $dueDate);
        $payerIds = array_values(array_filter(array_map(static fn (PlanEntry $entry): ?int => $entry->fee->payerId, $plan->entries)));
        $names = $this->members->getNames($payerIds);
        $uuids = $this->members->getUuids($payerIds);

        $groups = array();
        $total = 0.0;
        foreach (array(PlanEntry::LEFT_OUT, PlanEntry::READY, PlanEntry::NO_ACCOUNT) as $status) {
            $rows = array();
            foreach ($plan->getEntries($status) as $entry) {
                $total += $status === PlanEntry::READY ? $entry->fee->getOpen() : 0.0;
                $rows[] = array(
                    'id' => $entry->fee->id,
                    'uuid' => $entry->fee->uuid,
                    'name' => BillingPresenter::payerName($entry->fee, $names),
                    'amount' => Money::format($entry->fee->getOpen()),
                    'account' => $entry->account->iban === '' ? '' : Iban::mask($entry->account->iban) . ($entry->account->reference === '' ? '' : ' · ' . $entry->account->reference),
                    'hasChange' => $entry->account->hasChange(),
                    'issues' => array_map(static fn (string $issue): string => $gL10n->get($issue, $issue === 'PLG_FINANCE_COLLECTION_EXPIRED' ? array(PaymentPresenter::formatDate($entry->lastCollection)) : array()), $entry->issues),
                    'url' => isset($uuids[$entry->fee->payerId]) ? $this->url('account_edit', array('uuid' => $uuids[$entry->fee->payerId])) : ''
                );
            }
            $groups[$status] = BillingPresenter::sort($rows);
        }

        $page = $this->createPage('adm_finance_collection_new', $gL10n->get('PLG_FINANCE_COLLECTION_NEW') . ' ' . $year);
        $page->assignSmartyVariable('year', $year);
        $page->assignSmartyVariable('groups', $groups);
        $page->assignSmartyVariable('total', Money::format($total));
        $page->assignSmartyVariable('dueDate', $dueDate);
        $page->assignSmartyVariable('dueDateText', PaymentPresenter::formatDate($dueDate));
        $page->assignSmartyVariable('isMoved', $wish !== '' && $wish !== $dueDate);
        $page->assignSmartyVariable('isShort', $dueDate < (new DateTimeImmutable(DATE_NOW))->modify('+' . CollectionService::NOTICE_DAYS . ' days')->format('Y-m-d'));
        $page->assignSmartyVariable('today', DATE_NOW);
        $page->assignSmartyVariable('fingerprint', $plan->getFingerprint());
        $page->assignSmartyVariable('urlPage', $this->plugin->getUrl('index.php'));
        $page->assignSmartyVariable('urlSave', $this->url('collection_save', array('year' => $year)));
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        $this->assignObstacles($page);
        $page->addTemplateFile('finance.collection.new.tpl');

        return $page;
    }

    /**
     * Create the page of one collection.
     * @param string $uuid UUID of the collection.
     * @return PagePresenter Returns the page.
     * @throws Exception
     */
    public function createDetails(string $uuid): PagePresenter
    {
        global $gL10n, $gCurrentSession;

        $collection = $this->collections->getCollection($uuid);
        $page = $this->createPage('adm_finance_collection', $gL10n->get('PLG_FINANCE_COLLECTION') . ' ' . PaymentPresenter::formatDate($collection->dueDate));
        $page->assignSmartyVariable('collection', $this->describe($collection));
        $page->assignSmartyVariable('creditor', array('name' => $collection->creditor->name, 'iban' => Iban::mask($collection->creditor->iban), 'id' => $collection->creditor->id));
        $page->assignSmartyVariable('isCompleted', $collection->isCompleted());
        $page->assignSmartyVariable('isDue', $collection->dueDate <= DATE_NOW);
        $page->assignSmartyVariable('hasMembershipFee', $this->hasMembershipFee);
        $items = $this->collections->getItems($collection);
        $this->assignNotification($page, $collection, $items);
        $page->assignSmartyVariable('items', BillingPresenter::sort(array_map(static fn (CollectionItem $item): array => array(
            'id' => $item->id,
            'name' => $item->name,
            'amount' => Money::format($item->amount),
            'account' => ($collection->isCompleted() ? '•••• ' . $item->iban : Iban::mask($item->iban)) . ' · ' . $item->reference,
            'text' => $item->text,
            'hasChange' => $item->isNewAccount || $item->originalReference !== '',
            'notified' => $item->notified === '' ? '' : PaymentPresenter::formatDate(substr($item->notified, 0, 10))
        ), $items)));
        $page->assignSmartyVariable('exports', array(array('title' => $gL10n->get('PLG_FINANCE_EXPORT_CONTROL'), 'xlsx' => $this->url('collection_export', array('uuid' => $uuid, 'format' => Table::XLSX)), 'csv' => $this->url('collection_export', array('uuid' => $uuid, 'format' => Table::CSV)))));
        $page->assignSmartyVariable('letters', array(array('title' => $gL10n->get('PLG_FINANCE_EXPORT_LETTERS'), 'xlsx' => $this->url('collection_letters', array('uuid' => $uuid, 'format' => Table::XLSX)), 'csv' => $this->url('collection_letters', array('uuid' => $uuid, 'format' => Table::CSV)))));
        $page->assignSmartyVariable('urlFile', $this->url('collection_file', array('uuid' => $uuid)));
        $page->assignSmartyVariable('urlComplete', $this->url('collection_complete', array('uuid' => $uuid)));
        $page->assignSmartyVariable('urlDiscard', $this->url('collection_discard', array('uuid' => $uuid)));
        $page->assignSmartyVariable('urlFees', $this->url('fees', array('year' => $collection->year)));
        $page->assignSmartyVariable('csrfToken', $gCurrentSession->getCsrfToken());
        $page->addTemplateFile('finance.collection.tpl');

        return $page;
    }

    /**
     * Show who was informed by e-mail and who has no address.
     * @param PagePresenter $page The page.
     * @param Collection $collection The collection.
     * @param array<int,CollectionItem> $items Its direct debits.
     * @return void
     * @throws Exception
     */
    private function assignNotification(PagePresenter $page, Collection $collection, array $items): void
    {
        $emails = $this->prenotifications->getEmails($items);
        $groups = array('sent' => array(), 'pending' => array(), 'failed' => array(), 'missing' => array());
        foreach ($items as $item) {
            $groups[match (true) {
                $item->notified !== '' => 'sent',
                !isset($emails[$item->id]) => 'missing',
                $item->isNotifyFailed => 'failed',
                default => 'pending'
            }][] = $item;
        }
        $describe = static fn (CollectionItem $item): array => array('id' => $item->id, 'name' => $item->name, 'amount' => Money::format($item->amount), 'email' => $emails[$item->id] ?? '', 'reference' => $item->reference);
        $example = $groups['pending'][0] ?? $groups['failed'][0] ?? null;
        $canNotify = !$collection->isCompleted() && $collection->dueDate > DATE_NOW;
        $isShort = $collection->dueDate < (new DateTimeImmutable(DATE_NOW))->modify('+' . CollectionService::NOTICE_DAYS . ' days')->format('Y-m-d');

        $page->assignSmartyVariable('notify', array(
            'isPossible' => $canNotify,
            'isShort' => $canNotify && $isShort && count($groups['sent']) < count($items),
            'sent' => count($groups['sent']),
            'pending' => count($groups['pending']),
            'failed' => BillingPresenter::sort(array_map($describe, $groups['failed'])),
            'missing' => BillingPresenter::sort(array_map($describe, $groups['missing'])),
            'example' => $canNotify && $example !== null ? array('email' => $emails[$example->id], 'mail' => $this->prenotifications->createMail($collection, $example)) : null,
            'urlSend' => $this->url('collection_notify', array('uuid' => $collection->uuid)),
            'urlText' => $this->url('collection_text', array('uuid' => $collection->uuid))
        ));
    }

    /**
     * @param Collection $collection A collection.
     * @return array<string,mixed> Returns the texts for the template.
     */
    private function describe(Collection $collection): array
    {
        return array(
            'year' => $collection->year,
            'date' => PaymentPresenter::formatDate($collection->dueDate),
            'count' => $collection->count,
            'total' => Money::format($collection->total),
            'url' => $this->url('collection', array('uuid' => $collection->uuid))
        );
    }

    /**
     * Show what is missing before anything can be collected.
     * @param PagePresenter $page The page.
     * @return void
     * @throws Exception
     */
    private function assignObstacles(PagePresenter $page): void
    {
        global $gCurrentUser, $gL10n;

        $page->assignSmartyVariable('obstacles', array_map(static fn (string $key): string => $gL10n->get($key), $this->collections->getObstacles()));
        $page->assignSmartyVariable('urlPreferences', $gCurrentUser->isAdministrator() ? ADMIDIO_URL . FOLDER_MODULES . '/preferences.php?panel=' . $this->plugin->id : '');
        $page->assignSmartyVariable('hasMembershipFee', $this->hasMembershipFee);
    }
}
