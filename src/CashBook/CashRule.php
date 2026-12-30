<?php
/**
 ***********************************************************************************************
 * Rule for suggestions
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\CashBook;

/**
 * Suggests cost center and category for movements that contain a text.
 */
final class CashRule
{
    /**
     * @param string $uuid UUID of the rule.
     * @param string $text What has to be in name, purpose or text of the movement.
     * @param bool $isExpense True for money that is spent, false for money that is received.
     * @param string $category UUID of the category.
     * @param string $center UUID of the cost center, empty for none.
     */
    public function __construct(public readonly string $uuid, public readonly string $text, public readonly bool $isExpense, public readonly string $category, public readonly string $center)
    {
    }

    /**
     * Find out whether the text begins at a word of the movement, so "Stadtwerk" also fits to "Stadtwerke Nord".
     * @param Movement $movement A movement.
     * @return bool Returns true if the rule applies.
     */
    public function matches(Movement $movement): bool
    {
        return $this->isExpense === $movement->cents < 0
            && str_contains(' ' . Movement::normalize($movement->partner . ' ' . $movement->purpose . ' ' . $movement->text), ' ' . Movement::normalize($this->text));
    }
}
