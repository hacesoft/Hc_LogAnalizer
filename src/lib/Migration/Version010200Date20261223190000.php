<?php
/**
 * Trvalá šifrovaná fronta externího logování a její stav.
 * Předpony: o objekt, a pole, fn funkce.
 * 2026-12-23 / 1.2.0: nativní migrace.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\SimpleMigrationStep;
use OCP\Migration\IOutput;

final class Version010200Date20261223190000 extends SimpleMigrationStep {
    // -------------------------------------------------------------------
    /** Přidá prázdné tabulky; žádné automatické externí logování. @param IOutput $oOutput Výstup. @param Closure $fnSchema Schéma. @param array $aOptions Volby. @return ISchemaWrapper */
    public function changeSchema(IOutput $oOutput,Closure $fnSchema,array $aOptions): ISchemaWrapper {
        $oSchema=$fnSchema();
        if (!$oSchema->hasTable('hc_hclog_fwd_queue')) {
            $oTable=$oSchema->createTable('hc_hclog_fwd_queue');
            $oTable->addColumn('id',Types::BIGINT,['notnull'=>true]);
            $oTable->addColumn('event_id',Types::STRING,['length'=>32,'notnull'=>true]);
            $oTable->addColumn('payload',Types::TEXT,['length'=>16777215,'notnull'=>true]);
            $oTable->addColumn('bytes',Types::INTEGER,['notnull'=>true]);
            $oTable->setPrimaryKey(['id']);
        }
        if (!$oSchema->hasTable('hc_hclog_fwd_meta')) {
            $oTable=$oSchema->createTable('hc_hclog_fwd_meta');
            $oTable->addColumn('id',Types::INTEGER,['notnull'=>true]);
            $oTable->addColumn('payload',Types::TEXT,['length'=>65535,'notnull'=>true]);
            $oTable->setPrimaryKey(['id']);
        }
        return $oSchema;
    }
}
