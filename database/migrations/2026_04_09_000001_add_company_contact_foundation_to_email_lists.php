<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('email_company_contacts')) {
            Schema::create('email_company_contacts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('clients')->cascadeOnDelete();
                $table->string('name')->nullable();
                $table->string('email')->nullable();
                $table->json('extra_data')->nullable();
                $table->json('raw_data')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'email'], 'email_company_contacts_company_email_unique');
                $table->index('company_id');
                $table->index('email');
            });
        }

        if (! Schema::hasTable('email_contact_list')) {
            Schema::create('email_contact_list', function (Blueprint $table) {
                $table->id();
                $table->foreignId('contact_id')->constrained('email_company_contacts')->cascadeOnDelete();
                $table->foreignId('list_id')->constrained('email_lists')->cascadeOnDelete();
                $table->unsignedInteger('row_position')->default(0);
                $table->timestamps();

                $table->unique(['contact_id', 'list_id'], 'email_contact_list_contact_list_unique');
                $table->index(['list_id', 'row_position'], 'email_contact_list_list_position_index');
            });
        }

        Schema::table('email_contacts', function (Blueprint $table) {
            if (! Schema::hasColumn('email_contacts', 'extra_data')) {
                $table->json('extra_data')->nullable()->after('data');
            }

            if (! Schema::hasColumn('email_contacts', 'raw_data')) {
                $table->json('raw_data')->nullable()->after('extra_data');
            }
        });

        DB::table('email_contacts')
            ->orderBy('id')
            ->chunkById(500, function ($contacts): void {
                foreach ($contacts as $contact) {
                    $legacyData = $this->decodeJsonColumn($contact->data ?? null);
                    $extraData = $this->decodeJsonColumn($contact->extra_data ?? null);
                    $rawData = $this->decodeJsonColumn($contact->raw_data ?? null);

                    $name = trim((string) ($contact->name ?? ($legacyData['name'] ?? '')));
                    $email = strtolower(trim((string) ($contact->email ?? ($legacyData['email'] ?? ''))));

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
                            'data' => json_encode($extraData),
                            'extra_data' => json_encode($extraData),
                            'raw_data' => json_encode($rawData),
                        ]);
                }
            });

        DB::table('email_lists')
            ->orderBy('id')
            ->chunkById(100, function ($lists): void {
                foreach ($lists as $list) {
                    $rows = DB::table('email_contacts')
                        ->where('list_id', $list->id)
                        ->orderBy('row_position')
                        ->orderBy('id')
                        ->get();

                    if ($rows->isEmpty()) {
                        DB::table('email_contact_list')->where('list_id', $list->id)->delete();

                        continue;
                    }

                    $payloadsByEmail = [];
                    $firstPositionByEmail = [];
                    $timestamp = now();

                    foreach ($rows as $index => $row) {
                        $rawData = $this->decodeJsonColumn($row->raw_data ?? null);
                        $extraData = $this->decodeJsonColumn($row->extra_data ?? null);
                        $legacyData = $this->decodeJsonColumn($row->data ?? null);

                        if ($extraData === []) {
                            $extraData = $legacyData;
                            unset($extraData['name'], $extraData['email']);
                        }

                        $email = strtolower(trim((string) ($row->email ?? ($rawData['email'] ?? ($legacyData['email'] ?? '')))));
                        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                            continue;
                        }

                        $name = trim((string) ($row->name ?? ($rawData['name'] ?? ($legacyData['name'] ?? ''))));
                        $rowPosition = (int) ($row->row_position ?: ($index + 1));
                        $rawData = $rawData !== [] ? $rawData : array_merge($extraData, [
                            'name' => $name,
                            'email' => $email,
                        ]);

                        $payloadsByEmail[$email] = [
                            'company_id' => $list->client_id,
                            'name' => $name !== '' ? $name : null,
                            'email' => $email,
                            'extra_data' => json_encode($extraData),
                            'raw_data' => json_encode($rawData),
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ];
                        $firstPositionByEmail[$email] ??= $rowPosition;
                    }

                    DB::table('email_contact_list')->where('list_id', $list->id)->delete();

                    if ($payloadsByEmail === []) {
                        continue;
                    }

                    foreach (array_chunk(array_values($payloadsByEmail), 500) as $chunk) {
                        DB::table('email_company_contacts')->upsert(
                            $chunk,
                            ['company_id', 'email'],
                            ['name', 'extra_data', 'raw_data', 'updated_at']
                        );
                    }

                    $contactIdsByEmail = DB::table('email_company_contacts')
                        ->where('company_id', $list->client_id)
                        ->whereIn('email', array_keys($payloadsByEmail))
                        ->pluck('id', 'email')
                        ->all();

                    $pivotRows = [];
                    foreach ($firstPositionByEmail as $email => $position) {
                        if (! isset($contactIdsByEmail[$email])) {
                            continue;
                        }

                        $pivotRows[] = [
                            'contact_id' => $contactIdsByEmail[$email],
                            'list_id' => $list->id,
                            'row_position' => $position,
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ];
                    }

                    foreach (array_chunk($pivotRows, 500) as $chunk) {
                        if ($chunk !== []) {
                            DB::table('email_contact_list')->insert($chunk);
                        }
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('email_contacts', function (Blueprint $table) {
            if (Schema::hasColumn('email_contacts', 'raw_data')) {
                $table->dropColumn('raw_data');
            }

            if (Schema::hasColumn('email_contacts', 'extra_data')) {
                $table->dropColumn('extra_data');
            }
        });

        Schema::dropIfExists('email_contact_list');
        Schema::dropIfExists('email_company_contacts');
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