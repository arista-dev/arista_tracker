<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Aws\SecretsManager\SecretsManagerClient;
use Illuminate\Support\Facades\Cache;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        try {
            $secretPgsql = null;
            if (config('app.env') === 'production' || config('app.env') === 'staging') {
                // Cache secret selama 6 jam agar tidak boros request API ke AWS
                $secretPgsql = Cache::remember('aws_db_secrets_central', 21600, function () {
                    $client = new SecretsManagerClient([
                        'version' => 'latest',
                        'region' => 'ap-southeast-1'
                    ]);

                    $result = $client->getSecretValue(['SecretId' => 'adms/DB-ARISTA-CENTRAL/ars-tracking/sql']);
                    return json_decode($result['SecretString'], true);

                });

            } else {


                // Cache secret selama 6 jam agar tidak boros request API ke AWS
                $secretPgsql = Cache::remember('aws_db_secrets', 21600, function () {
                    $client = new SecretsManagerClient([
                        'version' => 'latest',
                        'region' => 'ap-southeast-1',
                        'profile' => 'adms-prod-dev'
                    ]);

                    $result = $client->getSecretValue(['SecretId' => 'adms/Development/ARS-TRACKER/postgres']);
                    return json_decode($result['SecretString'], true);

                });
            }

            Config::set('database.connections.pgsql.host', $secretPgsql['host']);
            Config::set('database.connections.pgsql.port', $secretPgsql['port']);
            Config::set('database.connections.pgsql.database', $secretPgsql['database']);
            Config::set('database.connections.pgsql.username', $secretPgsql['username']);
            Config::set('database.connections.pgsql.password', $secretPgsql['password']);

            DB::purge('pgsql');

            if (in_array(config('app.env'), ['production', 'staging'])) {
                URL::forceScheme('https');
            }

        } catch (\Throwable $e) {

            Log::error('AWS BOOT FAILED', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Temporarily rethrow to expose the actual failure.
            throw $e;
        }


    }
}