<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1) Agregar la columna monto_ajustes junto a montocompromiso
        Schema::table('compromisos', function (Blueprint $table) {
            $table->double('monto_ajustes', 25, 2)->default(0)->after('montocompromiso');
        });

        // 2) Usar una transacción para no dejar la base de datos a medias si algo falla
        DB::transaction(function () {
            
            // A) Poblar el total del ajuste en la cabecera
            DB::statement("
                UPDATE ajustescompromisos ac
                SET montoajuste = COALESCE((
                    SELECT SUM(da.montoajuste)
                    FROM detallesajustes da
                    WHERE da.ajustes_id = ac.id
                ), 0)
            ");

            // B) Calcular cuánto se ha ajustado en total por cada compromiso
            DB::statement("
                UPDATE compromisos c
                SET monto_ajustes = COALESCE((
                    SELECT SUM(
                        CASE
                            WHEN ac.tipo = '1' THEN  ac.montoajuste
                            WHEN ac.tipo = '2' THEN -ac.montoajuste
                            ELSE 0
                        END
                    )
                    FROM ajustescompromisos ac
                    WHERE ac.compromiso_id = c.id
                      AND ac.status = 'PR'
                ), 0)
            ");

            // C) Restaurar el monto original (Monto actual ensuciado - Total de ajustes)
            DB::statement("
                UPDATE compromisos
                SET montocompromiso = montocompromiso - monto_ajustes
            ");
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            DB::statement("UPDATE compromisos SET montocompromiso = montocompromiso + monto_ajustes");
        });

        Schema::table('compromisos', function (Blueprint $table) {
            $table->dropColumn('monto_ajustes');
        });
    }
};