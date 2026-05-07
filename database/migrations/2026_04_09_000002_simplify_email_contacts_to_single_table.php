<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('email_contacts')) {
            return;
        }

        Schema::table('email_contacts', function (Blueprint $table) {
            if (! Schema::hasColumn('email_contacts', 'client_id')) {
                $table->foreignId('client_id')->nullable()->after('id')->constrained('clients')->cascadeOnDelete();
            }

            if (! Schema::hasColumn('email_contacts', 'extra_data')) {
                $table->json('extra_data')->nullable()->after('email');
            }

            if (! Schema::hasColumn('email_contacts', 'raw_data')) {
                $table->json('raw_data')->nullable()->after('extra_data');
            }
        });

        $listClientMap = DB::table('email_lists')->pluck('client_id', 'id');

        DB::table('email_contacts')
            ->orderBy('id')
            ->chunkById(500, function ($contacts) use ($listClientMap): void {
                foreach ($contacts as $contact) {
                    $legacyData = $this->decodeJsonColumn($contact->data ?? null);
                    $extraData = $this->decodeJsonColumn($contact->extra_data ?? null);
                    $rawData = $this->decodeJsonColumn($contact->raw_data ?? null);
                    $name = trim((string) ($contact->name ?? ($legacyData['name'] ?? ($rawData['name'] ?? ''))));
                    $email = strtolower(trim((string) ($contact->email ?? ($legacyData['email'] ?? ($rawData['email'] ?? '')))));

                    if ($extraData === []) {
                        $extraData = $legacyData;
                        unset($extraData['name'], $extraData['email']);
                    }

                    if ($rawData === []) {
                        $rawData = array_merge($extraData, [
                            'name' => $name,
                            'email' => $email,
                        ]);
                    }

                    DB::table('email_contacts')
                        ->where('id', $contact->id)
                        ->update([
                            'client_id' => $contact->client_id ?: ($listClientMap[$contact->list_id] ?? null),
                            'name' => $name !== '' ? $name : null,
                            'email' => $email,
                            'extra_data' => json_encode($extraData),
                            'raw_data' => json_encode($rawData),
                        ]);
                }
            });

        try {
            Schema::table('email_contacts', function (Blueprint $table) {
                $table->index(['client_id', 'email'], 'email_contacts_client_email_index');
            });
        } catch (Throwable) {
        }

        try {
            Schema::table('email_contacts', function (Blueprint $table) {
                $table->index(['client_id', 'list_id'], 'email_contacts_client_list_index');
            });
        } catch (Throwable) {
        }

        if (Schema::hasColumn('email_contacts', 'data')) {
            Schema::table('email_contacts', function (Blueprint $table) {
                $table->dropColumn('data');
            });
        }

        Schema::dropIfExists('email_contact_list');
        Schema::dropIfExists('email_company_contacts');
    }

    public function down(): void
    {
        if (! Schema::hasTable('email_contacts')) {
            return;
        }

        Schema::table('email_contacts', function (Blueprint $table) {
            if (! Schema::hasColumn('email_contacts', 'data')) {
                $table->json('data')->nullable()->after('email');
            }
        });

        DB::table('email_contacts')
            ->orderBy('id')
            ->chunkById(500, function ($contacts): void {
                foreach ($contacts as $contact) {
                    $extraData = $this->decodeJsonColumn($contact->extra_data ?? null);
                    DB::table('email_contacts')
                        ->where('id', $contact->id)
                        ->update([
                            'data' => json_encode($extraData),
                        ]);
                }
            });
    }

    private function decodeJsonColumn(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (! is_string($value) || trim($value) === '') {
            return [];
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : [];
    }
};
