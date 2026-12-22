<?php
/**
 * Trvalé globální plány údržby; prázdná tabulka při instalaci i aktualizaci.
 * Předpony: o objekt, fn funkce, a pole.
 * 2026-12-21 / 1.0.23: nativní přidání úložiště bez změny historie.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\SimpleMigrationStep;
use OCP\Migration\IOutput;

final class Version010023Date20261221190000 extends SimpleMigrationStep {

    // -------------------------------------------------------------------
    /**
     * Přidá úložiště plánů a jejich posledních výsledků.
     * @param IOutput $oOutput Výstup migrace.
     * @param Closure $fnSchema Schéma před změnou.
     * @param array $aOptions Volby migrace.
     * @return ISchemaWrapper Doplněné schéma.
     */
    public function changeSchema(IOutput $oOutput, Closure $fnSchema, array $aOptions): ISchemaWrapper {
        $oSchema = $fnSchema();
        if (!$oSchema->hasTable('hc_hclog_maintenance')) {
            $oTable = $oSchema->createTable('hc_hclog_maintenance');
            $oTable->addColumn('id', Types::INTEGER, ['notnull'=>true]);
            $oTable->addColumn('payload', Types::TEXT, ['notnull'=>true, 'length'=>16777215]);
            $oTable->setPrimaryKey(['id']);
        }
        return $oSchema;
    }
}
