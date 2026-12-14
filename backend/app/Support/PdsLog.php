<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\PdsRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class PdsLog
{
    // Concept: Class constants (PHP manual, Classes and Objects > Class Constants)
    // Goal: list which relations belong to each page, and which fields are secret
    // Structure: private const NAME = [key => value];
    // Why: one place to change when a page or an encrypted field changes
    private const PAGE_RELATIONS = [
        1 => ['familyMembers', 'educations'],
        2 => ['eligibilities', 'workExperiences'],
        3 => ['voluntaryWorks', 'trainings', 'otherInformation'],
        4 => ['declaration', 'characterReferences'],
    ];

    // Encrypted fields, grouped by their key in the snapshot
    private const SECRET = [
        'personal' => ['umid_no', 'pagibig_no', 'philhealth_no', 'philsys_no', 'tin_no'],
        'declaration' => ['gov_id_no', 'q40b_id_no', 'q40c_id_no'],
    ];

    // Concept: Lazy eager loading (Eloquent > Relationships > Lazy Eager Loading)
    // Goal: take a picture of one page's data as it is in the database right now
    // Structure: $model->load([...]);
    // Why: load() always queries again, so "after" is not the old cached data
    public static function snapshot(PdsRecord $pds, int $page): array
    {
                $data = [];

        // Concept: Refreshing models (Eloquent > Refreshing Models)
        // Goal: read the columns again as the database stores them
        // Structure: $model->refresh();
        // Why: request values (1.7) differ in type from stored ones ("1.70")
        if ($page === 1) {
            $pds->refresh();
            $data['personal'] = Arr::only($pds->attributesToArray(), PdsRules::PAGE1_FIELDS);
        }

        $pds->load(self::PAGE_RELATIONS[$page]);
        foreach (self::PAGE_RELATIONS[$page] as $relation) {
            $value = $pds->$relation;

            // declaration is one row (or null); the others are lists
            $data[Str::snake($relation)] = $relation === 'declaration'
                ? ($value ? self::clean($value) : null)
                : $value->map(fn (Model $row) => self::clean($row))->all();
        }

        return $data;
    }

    // Concept: Arr::except (Helpers > Arrays)
    // Goal: drop ids and timestamps from a row
    // Structure: Arr::except($array, ['key']);
    // Why: replaced rows get new ids, which would look like a change
    private static function clean(Model $row): array
    {
        return Arr::except($row->toArray(), ['id', 'pds_record_id', 'created_at', 'updated_at']);
    }

    // Concept: unset (PHP manual, Variables)
    // Goal: log one page save without storing any ID number
    // Structure: unset($array['key']['key']);
    // Why: toArray() returns encrypted fields as plain text
    public static function pageSaved(int $actorId, PdsRecord $pds, int $page, array $before, array $after, bool $wasSaved): void
    {
        // Nothing changed on a page that was already saved: no log
        if ($wasSaved && $before === $after) {
            return;
        }

        $changed = [];

        foreach (self::SECRET as $section => $fields) {
            foreach ($fields as $field) {
                if (($before[$section][$field] ?? null) !== ($after[$section][$field] ?? null)) {
                    $changed[] = $field;
                }
                unset($before[$section][$field], $after[$section][$field]);
            }
        }

        ActivityLog::record($actorId, 'pds.page_saved', 'pds_record', $pds->id, $pds->user_id, $before, $after);
    }

    // Concept: Comparing before and after (PHP manual, Comparison Operators)
    // Goal: log only when the status really changes
    // Structure: if ($old !== $new) { ... }
    // Why: sync() runs on every save, but most saves change no status
    public static function statusChanged(int $actorId, PdsRecord $pds, bool $wasVerified, bool $wasIncomplete): void
    {
        if (! $wasVerified && $pds->verified_at !== null) {
            ActivityLog::record($actorId, 'pds.verified', 'pds_record', $pds->id, $pds->user_id);
        }

        if ($wasIncomplete !== (bool) $pds->has_incomplete) {
            ActivityLog::record(
                $actorId, 'pds.incomplete_changed', 'pds_record', $pds->id, $pds->user_id,
                ['has_incomplete' => $wasIncomplete],
                ['has_incomplete' => (bool) $pds->has_incomplete],
            );
        }
    }
}