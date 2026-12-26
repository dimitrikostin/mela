{{-- Форма возврата платежа: вставляется под строкой, с которой нажали «Вернуть» (спорные суммы или журнал операций) --}}
<tr>
                            <td colspan="{{ $colspan ?? 6 }}" style="background:var(--surface2)">
                                <div style="padding:8px 4px">
                                    <h3 style="margin-bottom:6px">Возврат по платежу №{{ $refundPayment->number ?? $refundPayment->id }}@if($refundSource === 'executor') (исполнитель)@endif</h3>
                                    <p class="muted small">Оплачено {{ \App\Support\Money::format($refundPayment->amount_kopecks) }}, уже возвращено {{ \App\Support\Money::format($refundPayment->refunded_kopecks) }}, доступно к возврату <b>{{ \App\Support\Money::format($refundPayment->refundable()) }}</b>.</p>

                                    <div class="actions" style="margin-bottom:14px">
                                        <label class="check" style="margin:0"><input type="radio" value="full" wire:model.live="refundType"> Полный возврат</label>
                                        <label class="check" style="margin:0"><input type="radio" value="partial" wire:model.live="refundType"> Частичный возврат</label>
                                    </div>

                                    <div class="row">
                                        <div class="field">
                                            <label for="refundAmount">Сумма возврата, ₽</label>
                                            <input id="refundAmount" class="input" type="text" inputmode="decimal" wire:model="refundAmount" @disabled($refundType === 'full') placeholder="Например, 500 или 499,50">
                                            @error('refundAmount')<p class="err">{{ $message }}</p>@enderror
                                        </div>
                                        <div class="field">
                                            <label for="refundReason">Причина (останется в журнале)</label>
                                            <input id="refundReason" class="input" type="text" wire:model="refundReason" placeholder="Например: спор по оплате">
                                            @error('refundReason')<p class="err">{{ $message }}</p>@enderror
                                        </div>
                                    </div>

                                    <label class="check">
                                        <input type="checkbox" wire:model="refundRevoke">
                                        <span>Отозвать оплаченное <span class="muted small">— @if($refundSource === 'executor')сократить оплаченный срок размещения услуги@else снять неиспользованные публикации, завершить подписку или убрать оплаченный приоритет@endif</span></span>
                                    </label>

                                    <div class="actions">
                                        <button type="button" class="btn btn-danger btn-sm" wire:click="submitRefund" data-confirm="Оформить возврат?">Оформить возврат</button>
                                        <button type="button" class="btn btn-ghost btn-sm" wire:click="cancelRefund">Отмена</button>
                                    </div>
                                </div>
                            </td>
                        </tr>
