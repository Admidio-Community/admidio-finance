<?php
/**
 ***********************************************************************************************
 * The file for the bank
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

namespace AdmidioPlugin\Finance\DirectDebit;


use AdmidioPlugin\Finance\Calculation\Decimal;
use DateTimeImmutable;
use SimpleXMLElement;

/**
 * Creates a SEPA core direct debit in the format pain.008.001.08. The rules are those of the German banks
 * (Anlage 3 of the DFUe-Abkommen). Every direct debit is marked as recurring, as the German banks recommend
 * also for the first one, and every changed account is reported with "SMNDA".
 */
final class SepaFile
{
    private const FORMAT = 'pain.008.001.08';

    /**
     * Create the file. The same collection always leads to the same file, so that the bank recognizes a
     * second upload by the message ID.
     * @param Collection $collection The collection.
     * @param array<int,CollectionItem> $items Its direct debits.
     * @return string Returns the content of the file.
     */
    public static function create(Collection $collection, array $items): string
    {
        $creditor = $collection->creditor;
        $id = str_replace('-', '', $collection->uuid);
        $count = (string)count($items);
        $total = self::amount(array_sum(array_map(static fn (CollectionItem $item): int => Decimal::cents($item->amount), $items)));

        $document = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><Document xmlns="urn:iso:std:iso:20022:tech:xsd:' . self::FORMAT . '"/>');
        $message = $document->addChild('CstmrDrctDbtInitn');
        $header = $message->addChild('GrpHdr');
        $header->addChild('MsgId', 'M' . $id);
        $header->addChild('CreDtTm', (new DateTimeImmutable($collection->created))->format('Y-m-d\TH:i:s'));
        $header->addChild('NbOfTxs', $count);
        $header->addChild('CtrlSum', $total);
        $header->addChild('InitgPty')->addChild('Nm', $creditor->name);

        $block = $message->addChild('PmtInf');
        $block->addChild('PmtInfId', 'P' . $id);
        $block->addChild('PmtMtd', 'DD');
        $block->addChild('NbOfTxs', $count);
        $block->addChild('CtrlSum', $total);
        $type = $block->addChild('PmtTpInf');
        $type->addChild('SvcLvl')->addChild('Cd', 'SEPA');
        $type->addChild('LclInstrm')->addChild('Cd', 'CORE');
        $type->addChild('SeqTp', 'RCUR');
        $block->addChild('ReqdColltnDt', $collection->dueDate);
        $block->addChild('Cdtr')->addChild('Nm', $creditor->name);
        $block->addChild('CdtrAcct')->addChild('Id')->addChild('IBAN', $creditor->iban);
        self::addBank($block->addChild('CdtrAgt'), $creditor->bic);
        $block->addChild('ChrgBr', 'SLEV');
        $scheme = $block->addChild('CdtrSchmeId')->addChild('Id')->addChild('PrvtId')->addChild('Othr');
        $scheme->addChild('Id', $creditor->id);
        $scheme->addChild('SchmeNm')->addChild('Prtry', 'SEPA');

        foreach ($items as $item) {
            self::addItem($block->addChild('DrctDbtTxInf'), $item, $id);
        }

        return (string)$document->asXML();
    }

    /**
     * @param SimpleXMLElement $node The element of the direct debit.
     * @param CollectionItem $item The direct debit.
     * @param string $id ID of the collection.
     * @return void
     */
    private static function addItem(SimpleXMLElement $node, CollectionItem $item, string $id): void
    {
        $node->addChild('PmtId')->addChild('EndToEndId', substr($id, 0, 20) . '-' . $item->id);
        $node->addChild('InstdAmt', self::amount(Decimal::cents($item->amount)))->addAttribute('Ccy', 'EUR');

        $mandate = $node->addChild('DrctDbtTx')->addChild('MndtRltdInf');
        $mandate->addChild('MndtId', $item->reference);
        $mandate->addChild('DtOfSgntr', $item->mandateDate);
        if ($item->originalReference !== '' || $item->isNewAccount) {
            $mandate->addChild('AmdmntInd', 'true');
            $change = $mandate->addChild('AmdmntInfDtls');
            if ($item->originalReference !== '') {
                $change->addChild('OrgnlMndtId', $item->originalReference);
            }
            if ($item->isNewAccount) {
                $change->addChild('OrgnlDbtrAcct')->addChild('Id')->addChild('Othr')->addChild('Id', Account::NEW_BANK);
            }
        }

        self::addBank($node->addChild('DbtrAgt'), $item->bic);
        $debtor = $node->addChild('Dbtr');
        $debtor->addChild('Nm', $item->name);
        if ($item->city !== '' && $item->country !== '') {
            $address = $debtor->addChild('PstlAdr');
            foreach (array('StrtNm' => $item->street, 'PstCd' => $item->postcode, 'TwnNm' => $item->city, 'Ctry' => $item->country) as $tag => $value) {
                if ($value !== '') {
                    $address->addChild($tag, $value);
                }
            }
        }
        $node->addChild('DbtrAcct')->addChild('Id')->addChild('IBAN', $item->iban);
        if ($item->text !== '') {
            $node->addChild('RmtInf')->addChild('Ustrd', $item->text);
        }
    }

    /**
     * @param SimpleXMLElement $node The element of the bank.
     * @param string $bic The BIC. Within the European Economic Area it is not needed.
     * @return void
     */
    private static function addBank(SimpleXMLElement $node, string $bic): void
    {
        $bank = $node->addChild('FinInstnId');
        if ($bic !== '') {
            $bank->addChild('BICFI', $bic);
        } else {
            $bank->addChild('Othr')->addChild('Id', 'NOTPROVIDED');
        }
    }

    /**
     * @param int $cents An amount in cents.
     * @return string Returns the amount in euros with a point, e.g. "48.00".
     */
    private static function amount(int $cents): string
    {
        return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
    }
}
