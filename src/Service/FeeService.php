<?php
/**
 ***********************************************************************************************
 * Calculates the fees of one organization
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\Service;

use Admidio\Infrastructure\Exception;
use AdmidioPlugin\Finance\Calculation\Calculator;
use AdmidioPlugin\Finance\Calculation\Notice;
use AdmidioPlugin\Finance\Calculation\Options;
use AdmidioPlugin\Finance\Calculation\Person;
use AdmidioPlugin\Finance\Calculation\Result;
use AdmidioPlugin\Finance\Calculation\Tariff;
use InvalidArgumentException;

/**
 * Brings tariffs, members, preferences and the calculation together, so that every page shows the same fees.
 */
final class FeeService
{
    /**
     * @param TariffService $tariffs The tariff list of the organization.
     * @param MemberService $members The members of the organization.
     * @param array<string,mixed> $settings The values of Plugin::getSettingValues().
     * @param AssociationMemberService|null $associations The fees that the club collects for associations.
     */
    public function __construct(private readonly TariffService $tariffs, private readonly MemberService $members, private readonly array $settings, private readonly ?AssociationMemberService $associations = null)
    {
    }

    /**
     * Calculate the fees of a year.
     * @param int $year The calendar year.
     * @return array{tariffs:array<int,Tariff>,people:array<int,Person>,result:Result,notices:array<int,Notice>} Returns the
     *         tariffs, the members, the fees and everything that has to be checked.
     * @throws Exception
     * @throws InvalidArgumentException if a preference is invalid
     */
    public function calculate(int $year): array
    {
        $options = Options::fromSettings($year, $this->settings);
        $tariffs = $this->tariffs->getTariffs();
        $people = $this->members->getPeople($year, $tariffs, $this->settings);
        if ($this->associations !== null) {
            $tariffs += $this->associations->getTariffs();
            foreach ($this->associations->getRoles($year) as $userId => $roles) {
                if (isset($people[$userId])) {
                    $people[$userId] = $people[$userId]->withRoles($roles);
                }
            }
        }
        $result = (new Calculator($options))->calculate($tariffs, $people);

        return array('tariffs' => $tariffs, 'people' => $people, 'result' => $result, 'notices' => array_merge($this->members->getNotices(), $result->notices));
    }
}
