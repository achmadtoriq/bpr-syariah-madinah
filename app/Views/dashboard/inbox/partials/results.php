<?php helper('dashboard'); ?>
            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-100 text-xs uppercase font-semibold text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-2 py-3 w-8 text-center">
                                <input type="checkbox" x-ref="selectAll" aria-label="Pilih semua email pada halaman ini" @change="toggleSelectAll($event)" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 size-4">
                            </th>
                            <th class="px-1 py-3 w-8 text-center" title="Status Dibaca"></th>
                            <th class="px-3 py-3 w-44">Pengirim</th>
                            <th class="px-3 py-3">Subjek & Pesan</th>
                            <th class="px-2 py-3 w-24 text-center">Lampiran</th>
                            <th class="px-2 py-3 w-28 whitespace-nowrap">Waktu</th>
                            <th class="px-3 py-3 w-28 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($emails)): ?>
                            <tr>
                                <td colspan="7" class="px-5 py-12 text-center text-slate-400">
                                    <?= view('dashboard/partials/empty_state', ['emptyIcon'=>'mail', 'emptyTitle'=>((string) ($search ?? '') !== '') ? 'Tidak ada email yang cocok' : 'Kotak masuk belum terisi', 'emptyDescription'=>((string) ($search ?? '') !== '') ? 'Coba kata kunci lain atau hapus pencarian untuk melihat semua email.' : 'Pesan akan muncul di sini setelah sinkronisasi email berhasil.']) ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($emails as $email): ?>
                                <tr class="hover:bg-slate-50/80 transition <?= $email['is_read'] == 0 ? 'bg-emerald-50/30 font-medium' : '' ?>">
                                    <td class="px-2 py-3 text-center">
                                        <input type="checkbox" value="<?= $email['id'] ?>" x-model="selectedEmails" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 size-4">
                                    </td>
                                    <td class="px-1 py-3 text-center">
                                        <?php if ($email['is_read'] == 0): ?>
                                            <span class="inline-block size-2 rounded-full bg-emerald-500" title="Belum Dibaca"></span>
                                        <?php else: ?>
                                            <span class="admin-icon text-slate-400 text-xs" title="Sudah Dibaca" aria-hidden="true"><?= dashboard_icon('mail') ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-3 py-3 w-44">
                                        <div class="font-bold text-slate-900 truncate max-w-40" title="<?= esc($email['sender_name']) ?>"><?= esc($email['sender_name']) ?></div>
                                        <div class="text-xs text-slate-500 truncate max-w-40" title="<?= esc($email['sender_email']) ?>"><?= esc($email['sender_email']) ?></div>
                                    </td>
                                    <td class="px-3 py-3">
                                        <a href="<?= base_url('inbox/detail/' . $email['id']) ?>" class="font-bold text-slate-900 hover:text-emerald-600 block line-clamp-1">
                                            <?= esc($email['subject']) ?>
                                        </a>
                                        <p class="text-xs text-slate-500 line-clamp-1 mt-0.5">
                                            <?= esc(mb_substr(strip_tags($email['body_text'] ?: $email['body_html']), 0, 90)) ?>
                                        </p>
                                    </td>
                                    <td class="px-2 py-3 text-center whitespace-nowrap">
                                        <?php if ($email['has_attachments']): ?>
                                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-bold text-emerald-800">
                                                <span class="admin-icon text-[10px]" aria-hidden="true"><?= dashboard_icon('attachment') ?></span> Ada File
                                            </span>
                                        <?php else: ?>
                                            <span class="text-slate-300 text-xs">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-2 py-3 whitespace-nowrap text-xs text-slate-500">
                                        <?= date('d M Y, H:i', strtotime($email['received_at'])) ?>
                                    </td>
                                    <td class="px-3 py-3 text-right whitespace-nowrap">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <a href="<?= base_url('inbox/detail/' . $email['id']) ?>" class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 shadow-xs transition hover:border-emerald-500 hover:text-emerald-700">
                                                <span class="admin-icon text-xs" aria-hidden="true"><?= dashboard_icon('eye') ?></span> Baca
                                            </a>
                                            <button @click="deleteEmail(<?= $email['id'] ?>)" class="inline-flex size-7 items-center justify-center rounded-md border border-red-200 bg-red-50 text-red-600 hover:bg-red-100 transition" title="Hapus Email">
                                                <span class="admin-icon text-xs" aria-hidden="true"><?= dashboard_icon('trash') ?></span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($pager): ?>
                <div data-inbox-pagination class="border-t border-slate-200 px-5 py-3">
                    <?= $pager->links('default', 'tailwind_pagination') ?>
                </div>
            <?php endif; ?>
