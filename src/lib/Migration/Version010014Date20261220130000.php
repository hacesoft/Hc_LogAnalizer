<?php
/** Denní agregace a trvalý kurzor. Předpony: o objekt, s text.
 * 2026-12-20 / 1.0.14: první nativní migrace.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\SimpleMigrationStep;
use OCP\Migration\IOutput;

final class Version010014Date20261220130000 extends SimpleMigrationStep {

    // -------------------------------------------------------------------
    /** Vytvoří tabulky přes nativní migraci. @param IOutput $oOutput Výstup. @param Closure $fnSchema Schéma. @param array $aOptions Volby. @return ISchemaWrapper */
    public function changeSchema(IOutput $oOutput, Closure $fnSchema, array $aOptions): ISchemaWrapper {
        $oSchema = $fnSchema();
        if (!$oSchema->hasTable('hc_hclog_stat_day')) {
            $oTable = $oSchema->createTable('hc_hclog_stat_day');
            $oTable->addColumn('day', Types::STRING, ['length'=>10, 'notnull'=>true]);
            foreach (['l0','l1','l2','l3','l4'] as $sColumn) {
                $oTable->addColumn($sColumn, Types::BIGINT, ['notnull'=>true,'default'=>0]);
            }
            $oTable->addColumn('note', Types::TEXT, ['notnull'=>false]);
            $oTable->addColumn('events', Types::TEXT, ['notnull'=>false]);
            $oTable->setPrimaryKey(['day']);
        }
        if (!$oSchema->hasTable('hc_hclog_stat_state')) {
            $oTable = $oSchema->createTable('hc_hclog_stat_state');
            $oTable->addColumn('id', Types::INTEGER, ['notnull'=>true]);
            $oTable->addColumn('payload', Types::TEXT, ['notnull'=>true,'length'=>16777215]);
            $oTable->setPrimaryKey(['id']);
        }
        return $oSchema;
    }
}
