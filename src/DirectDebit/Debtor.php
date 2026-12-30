<?php
/**
 ***********************************************************************************************
 * The person whose account is debited
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\DirectDebit;


/**
 * Name and address of a payer. Banks outside of the European Economic Area need the address.
 */
final class Debtor
{
    /** Admidio stores countries with three letters, banks need two. Only countries with SEPA direct debits. */
    private const COUNTRIES = array(
        'AND' => 'AD', 'ALB' => 'AL', 'AUT' => 'AT', 'BEL' => 'BE', 'BGR' => 'BG', 'CHE' => 'CH', 'CYP' => 'CY', 'CZE' => 'CZ', 'DEU' => 'DE',
        'DNK' => 'DK', 'EST' => 'EE', 'ESP' => 'ES', 'FIN' => 'FI', 'FRA' => 'FR', 'GBR' => 'GB', 'GIB' => 'GI', 'GRC' => 'GR', 'HRV' => 'HR',
        'HUN' => 'HU', 'IRL' => 'IE', 'ISL' => 'IS', 'ITA' => 'IT', 'LIE' => 'LI', 'LTU' => 'LT', 'LUX' => 'LU', 'LVA' => 'LV', 'MCO' => 'MC',
        'MDA' => 'MD', 'MNE' => 'ME', 'MKD' => 'MK', 'MLT' => 'MT', 'NLD' => 'NL', 'NOR' => 'NO', 'POL' => 'PL', 'PRT' => 'PT', 'ROU' => 'RO',
        'SRB' => 'RS', 'SWE' => 'SE', 'SVN' => 'SI', 'SVK' => 'SK', 'SMR' => 'SM', 'VAT' => 'VA'
    );

    public readonly string $name;
    public readonly string $street;
    public readonly string $postcode;
    public readonly string $city;
    public readonly string $country;

    /**
     * @param string $name First and last name.
     * @param string $street Street and number.
     * @param string $postcode Postcode.
     * @param string $city City.
     * @param string $country Country with three letters, e.g. "DEU".
     */
    public function __construct(string $name, string $street = '', string $postcode = '', string $city = '', string $country = '')
    {
        $this->name = SepaText::clean($name, Creditor::NAME_LENGTH);
        $this->street = SepaText::clean($street, 70);
        $this->postcode = SepaText::clean($postcode, 16);
        $this->city = SepaText::clean($city, 35);
        $this->country = self::COUNTRIES[$country] ?? '';
    }

    /**
     * @return bool Returns true if city and country are known, which is the least that the banks need.
     */
    public function hasAddress(): bool
    {
        return $this->city !== '' && $this->country !== '';
    }
}
