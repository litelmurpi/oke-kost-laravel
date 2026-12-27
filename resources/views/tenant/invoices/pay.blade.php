<x-layouts.tenant title="Kirim bukti bayar">
    <x-top-bar :back="route('tenant.invoices.show', $invoice)" title="Kirim bukti bayar" />

    <main class="px-5 py-4 flex-1 flex flex-col gap-5">
        <x-card sunken class="flex items-center justify-between gap-3">
            <div class="min-w-0">
                <small class="block text-[12px] mono text-[var(--text-3)]">{{ $invoice->code }}</small>
                <b class="block text-[15px] truncate">{{ $billing->invoiceTitle($invoice, $invoice->contract->cycle_months) }}</b>
            </div>
            <x-money :value="$total" size="md" />
        </x-card>

        @include('shared.bank-card', ['property' => $property])

        <form id="pay-form" method="POST" action="{{ route('tenant.invoices.pay.store', $invoice) }}" enctype="multipart/form-data" class="flex flex-col gap-4"
              x-data="{
                  proofError: '',
                  checkProof(input) {
                      const file = input.files[0];
                      this.proofError = '';
                      if (file && !/\.(jpe?g|png|pdf)$/i.test(file.name)) {
                          this.proofError = 'Bukti transfer harus berupa JPG, PNG, atau PDF.';
                      } else if (file && file.size > 2 * 1024 * 1024) {
                          this.proofError = 'Ukuran file bukti maksimal 2 MB.';
                      }
                      input.setCustomValidity(this.proofError);
                      input.setAttribute('aria-invalid', this.proofError ? 'true' : 'false');
                  }
              }">
            @csrf

            <x-field label="Foto atau PDF bukti transfer" for="proof" :error="$errors->first('proof')" hint="Format JPG, PNG, atau PDF maksimal 2 MB.">
                <input id="proof" name="proof" type="file" accept="image/jpeg,image/png,application/pdf" class="oke-input py-2.5 text-[13px]"
                       @change="checkProof($el)" aria-describedby="proof-feedback" required>
                <p id="proof-feedback" x-show="proofError" x-cloak x-text="proofError" aria-live="polite" class="text-[12.5px] font-semibold text-[var(--late)]"></p>
            </x-field>

            @if($errors->any())
                <p class="text-[13px] text-[var(--text-2)]">Pilih ulang berkas bukti sebelum mengirim formulir kembali.</p>
            @endif

            <x-field label="Nominal yang ditransfer (Rp)" for="amount" :error="$errors->first('amount')">
                <input id="amount" name="amount" type="number" min="1000" value="{{ old('amount', $total) }}" class="oke-input mono" required>
            </x-field>

            <x-field label="Tanggal transfer" for="transfer_date" :error="$errors->first('transfer_date')">
                <input id="transfer_date" name="transfer_date" type="date" max="{{ $today->toDateString() }}" value="{{ old('transfer_date', $today->toDateString()) }}" class="oke-input" required>
            </x-field>

            <x-field label="Catatan untuk pemilik" for="pay_note" optional>
                <input id="pay_note" name="note" type="text" maxlength="140" value="{{ old('note') }}" placeholder="mis. transfer dari rekening orang tua" class="oke-input">
            </x-field>
        </form>
    </main>

    <x-action-bar>
        <button type="submit" form="pay-form" class="oke-btn oke-btn-primary w-full">Kirim untuk dicek</button>
    </x-action-bar>
</x-layouts.tenant>
