<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\Contract;
use App\Models\Owner;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class TicketService
{
    public const STATUS_LABELS = [
        'new' => 'Baru',
        'in_progress' => 'Diproses',
        'done' => 'Selesai',
    ];

    public const CATEGORY_LABELS = [
        'air' => 'Air',
        'listrik' => 'Listrik',
        'internet' => 'Internet',
        'kebersihan' => 'Kebersihan',
        'fasilitas' => 'Fasilitas kamar',
        'lainnya' => 'Lainnya',
    ];

    private const NEXT_ALLOWED = [
        'new' => ['in_progress', 'done'],
        'in_progress' => ['done'],
        'done' => ['in_progress'],
    ];

    public function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::NEXT_ALLOWED[$from] ?? [], true);
    }

    /**
     * @param  string[]  $photos
     */
    public function createTicket(
        Tenant $tenant,
        string $category,
        string $title,
        string $description,
        array $photos = [],
        ?CarbonImmutable $now = null,
    ): Ticket {
        $now = $now ?? Clock::now();

        return DB::transaction(function () use ($tenant, $category, $title, $description, $photos, $now) {
            $contract = Contract::where('tenant_id', $tenant->id)
                ->where('status', 'active')
                ->with('room.property.owner')
                ->first();
            if (! $contract) {
                throw new DomainException('Keluhan hanya bisa dikirim saat masih menyewa.');
            }

            $owner = Owner::where('id', $contract->room->property->owner_id)->lockForUpdate()->firstOrFail();
            $seq = $owner->ticket_seq + 1;
            $yyyymm = $now->format('Ym');

            $code = sprintf('TCK-%s-%03d', $yyyymm, $seq);
            while (Ticket::where('code', $code)->exists()) {
                $seq++;
                $code = sprintf('TCK-%s-%03d', $yyyymm, $seq);
            }
            $owner->update(['ticket_seq' => $seq]);

            return Ticket::create([
                'code' => $code,
                'contract_id' => $contract->id,
                'category' => $category,
                'title' => trim($title),
                'description' => trim($description),
                'photos' => array_values($photos),
                'status' => 'new',
                'created_at' => $now->toDateTimeString(),
            ]);
        });
    }

    public function updateTicket(
        Ticket $ticket,
        string $byRole,
        ?string $message = null,
        ?string $status = null,
        ?CarbonImmutable $now = null,
    ): Ticket {
        $now = $now ?? Clock::now();

        return DB::transaction(function () use ($ticket, $byRole, $message, $status, $now) {
            $t = Ticket::where('id', $ticket->id)->lockForUpdate()->firstOrFail();
            $text = $message !== null ? trim($message) : '';
            $changed = $status !== null && $status !== '' && $status !== $t->status;

            if ($text === '' && ! $changed) {
                throw new DomainException('Tulis tanggapan atau pilih status.');
            }

            if ($changed) {
                if ($byRole === 'tenant' && $status !== 'in_progress') {
                    throw new DomainException('Penghuni hanya bisa membuka kembali keluhan.');
                }
                if (! $this->canTransition($t->status, $status)) {
                    throw new DomainException('Perubahan status tidak valid.');
                }
                $t->update([
                    'status' => $status,
                    'closed_at' => $status === 'done' ? $now->toDateTimeString() : null,
                ]);
            }

            $t->updates()->create([
                'author_role' => $byRole,
                'message' => $text !== '' ? $text : null,
                'status_after' => $changed ? $status : null,
                'created_at' => $now->toDateTimeString(),
            ]);

            return $t->fresh('updates');
        });
    }
}
