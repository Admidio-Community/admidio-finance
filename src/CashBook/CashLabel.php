<?php
/**
 ***********************************************************************************************
 * A cost center or a category of the cash book
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\CashBook;

/**
 * Tells what an amount belongs to. A cost center names the part of the club, a category the reason. Both have a name and a kind.
 */
final class CashLabel
{
    public const CENTER = 'center';
    public const CATEGORY = 'category';

    /** A category whose amounts the club only passes on. */
    public const TRANSIT = 'transit';

    /** Text ID of each kind by type. */
    public const KINDS = array(
        self::CENTER => array(
            'ideal' => 'PLG_FINANCE_LABEL_IDEAL',
            'assets' => 'PLG_FINANCE_LABEL_ASSETS',
            'purpose' => 'PLG_FINANCE_LABEL_PURPOSE',
            'business' => 'PLG_FINANCE_LABEL_BUSINESS',
            'none' => 'PLG_FINANCE_LABEL_NONE'
        ),
        self::CATEGORY => array(
            'income' => 'PLG_FINANCE_LABEL_INCOME',
            'expense' => 'PLG_FINANCE_LABEL_EXPENSE',
            self::TRANSIT => 'PLG_FINANCE_LABEL_TRANSIT'
        )
    );

    /**
     * @param int $id ID of the label.
     * @param string $uuid UUID of the label.
     * @param string $type CENTER or CATEGORY.
     * @param string $name Its name.
     * @param string $kind One of the kinds of its type.
     * @param bool $isHidden True if it is no longer offered.
     * @param bool $isDefault True if the payments of the fees belong to it.
     * @param string $code Short form of a cost center for the numbers of receipts, empty for none.
     * @param bool $isDonation True for a category with donations.
     * @param float $tax Rate of the value added tax in percent that is part of the amounts of a category, 0 for none.
     */
    public function __construct(
        public readonly int $id,
        public readonly string $uuid,
        public readonly string $type,
        public readonly string $name,
        public readonly string $kind,
        public readonly bool $isHidden = false,
        public readonly bool $isDefault = false,
        public readonly string $code = '',
        public readonly bool $isDonation = false,
        public readonly float $tax = 0.0
    ) {
    }
}
