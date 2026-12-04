<?php

namespace App\Console\Commands;

use App\Models\AdminAudit;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use LogicException;

class ManageAdministrator extends Command
{
    protected $signature = 'app:administrator {email : Exact email address of the existing account} {action : promote, demote, deactivate, or reactivate} {--operator= : Name or identifier of the operator performing this action}';

    protected $description = 'Promote, demote, deactivate, or reactivate an existing account with an audit record';

    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $action = (string) $this->argument('action');
        $operator = trim((string) $this->option('operator'));

        if (! in_array($action, ['promote', 'demote', 'deactivate', 'reactivate'], true)) {
            $this->error('Action must be promote, demote, deactivate, or reactivate.');

            return self::FAILURE;
        }

        if ($operator === '') {
            $this->error('Provide the operator with --operator.');

            return self::FAILURE;
        }

        $target = User::query()->where('email', $email)->first();

        if ($target === null) {
            $this->error('No account exists with that exact email address.');

            return self::FAILURE;
        }

        $this->line("Target: {$target->name} <{$target->email}>");
        $this->line('Current administrator state: '.($target->is_admin ? 'yes' : 'no'));
        $this->line('Current active state: '.($target->is_active ? 'yes' : 'no'));

        if (! $this->confirm("Confirm {$action} for {$target->email}?", false)) {
            $this->error('No change was made. Run interactively and confirm the target action.');

            return self::FAILURE;
        }

        try {
            $changed = DB::transaction(function () use ($target, $action, $operator): bool {
                User::query()
                    ->where('is_admin', true)
                    ->where('is_active', true)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $lockedTarget = User::query()->lockForUpdate()->findOrFail($target->id);

                if (
                    in_array($action, ['demote', 'deactivate'], true)
                    && $lockedTarget->is_admin
                    && $lockedTarget->is_active
                    && User::query()->where('is_admin', true)->where('is_active', true)->count() <= 1
                ) {
                    throw new LogicException('The final active administrator cannot be demoted or deactivated.');
                }

                $attributes = match ($action) {
                    'promote' => ['is_admin' => true],
                    'demote' => ['is_admin' => false],
                    'deactivate' => ['is_active' => false],
                    'reactivate' => ['is_active' => true],
                };

                $hasChanged = collect($attributes)->contains(
                    fn (bool $value, string $key): bool => $lockedTarget->{$key} !== $value,
                );

                if (! $hasChanged) {
                    return false;
                }

                if ($action === 'promote' && ! $lockedTarget->is_active) {
                    throw new LogicException('Reactivate the account before promoting it.');
                }

                $lockedTarget->forceFill($attributes)->save();

                AdminAudit::query()->create([
                    'operator' => $operator,
                    'target_user_id' => $lockedTarget->id,
                    'target_email' => $lockedTarget->email,
                    'action' => $action,
                ]);

                return true;
            });
        } catch (LogicException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info($changed ? 'Account updated and audit recorded.' : 'Account already has the requested state.');

        return self::SUCCESS;
    }
}
