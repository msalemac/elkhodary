<?php

namespace Modules\System\Filament\Resources\Users\Pages;

use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Modules\System\Filament\Concerns\LogsUserChanges;
use Modules\System\Filament\Resources\Users\UserResource;

class EditUser extends EditRecord
{
    use LogsUserChanges;

    protected static string $resource = UserResource::class;

    protected bool $passwordChanged = false;

    protected function getHeaderActions(): array
    {
        return [
            // الحذف بيتسجّل في السجل من SystemServiceProvider (أي طريق حذف)
            DeleteAction::make()->visible(fn (User $record): bool => UserResource::canDelete($record)),
        ];
    }

    protected function beforeSave(): void
    {
        $this->snapshotUser($this->record);
        $this->passwordChanged = filled($this->data['password'] ?? null);
    }

    protected function afterSave(): void
    {
        /** @var User $user */
        $user = $this->record;

        // التعديل ممكن يترفض من حماية الموديل (آخر مطوّر) — نتأكد إنه اتحفظ فعلًا
        if ($user->isDirty()) {
            Notification::make()->danger()->title('ما اتحفظش')
                ->body('التعديل ده ممنوع على آخر مطوّر مفعّل.')->send();

            return;
        }

        $this->logUserChanges($user, 'updated', $this->passwordChanged);
    }
}
