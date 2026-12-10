@extends('layouts.app-layout')

@section('title', 'Detail Tiket #' . $ticket->ticket_number)
@section('subtitle', $ticket->title)

@section('content')
    <div class="space-y-6">

        <!-- Top Navigation & Flash Alerts -->
        <div class="flex items-center justify-between">
            <a href="{{ $isStaff ? route('ticket.tasks') : route('ticket.my-tickets') }}"
                class="inline-flex items-center gap-2 text-sm font-semibold text-gray-500 hover:text-gray-900 dark:hover:text-white transition">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                <span>{{ $isStaff ? 'Kembali ke Board' : 'Kembali ke Tiket Saya' }}</span>
            </a>
            <span class="text-xs text-gray-400">Diajukan: {{ $ticket->created_at->translatedFormat('d F Y, H:i') }}</span>
        </div>

        @if (session('success'))
            <div
                class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-900 text-emerald-700 dark:text-emerald-400 text-sm font-semibold flex items-center gap-2">
                <i data-lucide="check-circle" class="w-5 h-5 shrink-0"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div
                class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-rose-700 dark:text-rose-400 text-xs font-semibold space-y-1">
                @foreach ($errors->all() as $error)
                    <p class="flex items-center gap-2"><i data-lucide="alert-triangle" class="w-4 h-4 shrink-0"></i>
                        {{ $error }}</p>
                @endforeach
            </div>
        @endif

        <!-- Supportive Status Banners -->
        @if ($ticket->status === 'redirected')
            <div
                class="p-5 rounded-3xl bg-gradient-to-r from-orange-50 to-amber-50 dark:from-orange-950/40 dark:to-amber-950/30 border border-orange-200 dark:border-orange-900/50 flex items-start gap-4">
                <div
                    class="w-10 h-10 rounded-2xl bg-orange-600 text-white flex items-center justify-center shrink-0 shadow-sm mt-0.5">
                    <i data-lucide="network" class="w-5 h-5"></i>
                </div>
                <div class="text-sm">
                    <h4 class="font-bold text-orange-900 dark:text-orange-200">Dialihkan ke Sistem Terpusat (Bandung)</h4>
                    <p class="text-orange-800/80 dark:text-orange-300/80 text-xs mt-1 leading-relaxed">
                        Kendala ini memerlukan wewenang/sinkronisasi teknis pada sistem terpusat Telkom University.
                        Tim PuTI Surabaya bertindak sebagai pendamping Anda dan sedang mengawal tiket ini hingga selesai.
                        @if ($ticket->central_ticket_ref)
                            <span
                                class="block mt-1.5 font-mono font-bold text-xs text-orange-900 dark:text-orange-100 bg-orange-100/70 dark:bg-orange-900/60 px-2.5 py-1 rounded-lg w-fit">
                                No. Rujukan Helpdesk Pusat: #{{ $ticket->central_ticket_ref }}
                            </span>
                        @endif
                    </p>
                </div>
            </div>
        @elseif($ticket->needsClarification())
            <div
                class="p-5 rounded-3xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900/60 flex items-start gap-4">
                <div
                    class="w-10 h-10 rounded-2xl bg-amber-500 text-white flex items-center justify-center shrink-0 shadow-sm mt-0.5">
                    <i data-lucide="alert-circle" class="w-5 h-5"></i>
                </div>
                <div class="text-sm">
                    <h4 class="font-bold text-amber-900 dark:text-amber-200">Menunggu Informasi Tambahan dari Anda</h4>
                    <p class="text-amber-800/80 dark:text-amber-300/80 text-xs mt-1 leading-relaxed">
                        Teknisi atau asisten virtual kami membutuhkan detail tambahan (seperti nama ruangan atau gejala
                        spesifik) agar penanganan dapat dilanjutkan. Silakan berikan balasan Anda pada kolom pesan di bawah.
                    </p>
                </div>
            </div>
        @elseif($ticket->status === 'failed')
            <div
                class="p-5 rounded-3xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/60 flex items-start gap-4">
                <div
                    class="w-10 h-10 rounded-2xl bg-rose-600 text-white flex items-center justify-center shrink-0 shadow-sm mt-0.5">
                    <i data-lucide="alert-octagon" class="w-5 h-5"></i>
                </div>
                <div class="text-sm">
                    <h4 class="font-bold text-rose-900 dark:text-rose-200">Kendala Belum Berhasil Diselesaikan (Gagal
                        Ditangani)</h4>
                    <p class="text-rose-800/80 dark:text-rose-300/80 text-xs mt-1 leading-relaxed">
                        Penanganan telah dilakukan namun kendala belum sepenuhnya teratasi. Teknisi dapat membuka kembali
                        (reopen) tiket ini untuk penanganan lanjutan.
                        @if ($ticket->status_note)
                            <span
                                class="block mt-1.5 font-medium text-xs text-rose-900 dark:text-rose-100 bg-rose-100/70 dark:bg-rose-900/60 px-2.5 py-1 rounded-lg w-fit">
                                Catatan: {{ $ticket->status_note }}
                            </span>
                        @endif
                    </p>
                </div>
            </div>
        @elseif($ticket->status === 'canceled')
            <div
                class="p-5 rounded-3xl bg-gray-100 dark:bg-gray-800/80 border border-gray-200 dark:border-gray-700 flex items-start gap-4">
                <div
                    class="w-10 h-10 rounded-2xl bg-gray-600 text-white flex items-center justify-center shrink-0 shadow-sm mt-0.5">
                    <i data-lucide="ban" class="w-5 h-5"></i>
                </div>
                <div class="text-sm">
                    <h4 class="font-bold text-gray-900 dark:text-gray-200">Tiket Dibatalkan</h4>
                    <p class="text-gray-600 dark:text-gray-400 text-xs mt-1 leading-relaxed">
                        @if ($ticket->cancel_reason === 'transferred_unit' && $ticket->transferred_unit)
                            Tiket ini telah dialihkan penanganannya ke unit kampus terkait:
                            <strong>{{ $ticket->transferred_unit }}</strong>.
                        @else
                            Tiket ini telah dibatalkan atau diselesaikan secara mandiri oleh pelapor.
                        @endif
                        @if ($ticket->status_note)
                            <span
                                class="block mt-1 text-gray-700 dark:text-gray-300 italic">"{{ $ticket->status_note }}"</span>
                        @endif
                    </p>
                </div>
            </div>
        @endif

        <!-- Main 2-Column Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <!-- Left/Main Column: Complaint Card + Conversation Thread (2 Cols) -->
            <div class="lg:col-span-2 space-y-6">
                @php
                    $lunaMessages = $ticket->messages->where('sender_type', 'ai_luna')->values();
                    $normalizedComplaint = trim((string) $ticket->description);
                    $firstComplaintMsg = $ticket->messages->first(function ($m) use ($normalizedComplaint): bool {
                        return $m->sender_type === 'user' && trim((string) $m->message) === $normalizedComplaint;
                    });
                    $initialComplaintMessageId = $firstComplaintMsg?->id;

                    $chatMessages = $ticket->messages
                        ->reject(function ($m) use ($initialComplaintMessageId, $isStaff): bool {
                            if ($m->sender_type === 'ai_luna') {
                                return true;
                            }
                            if ($initialComplaintMessageId !== null && $m->id === $initialComplaintMessageId) {
                                return true;
                            }
                            if ($m->is_internal && !$isStaff) {
                                return true;
                            }

                            return false;
                        })
                        ->values();

                    $sourceChannelLabel = match ($ticket->source_channel) {
                        'whatsapp_luna' => 'WhatsApp Luna',
                        default => 'Web Portal',
                    };
                    $viewerIsCollaborator = $ticket->collaborators->contains('id', auth()->id());
                    $viewerIsReporter =
                        auth()->id() === $ticket->user_id &&
                        auth()->id() !== $ticket->assigned_to &&
                        !$viewerIsCollaborator;
                @endphp

                <!-- Card #1: Detail Keluhan & Laporan (includes Luna AI intake triage) -->
                <div
                    class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-5">
                    <div
                        class="border-b border-gray-100 dark:border-gray-800 pb-4 flex flex-wrap items-start justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-telkom-600 dark:text-telkom-400">
                                    <i data-lucide="file-text" class="w-4 h-4"></i>
                                    <span>Detail Keluhan & Laporan</span>
                                </span>
                                <span
                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700">
                                    <i data-lucide="{{ $ticket->source_channel === 'whatsapp_luna' ? 'message-circle' : 'globe' }}"
                                        class="w-3 h-3"></i>
                                    <span>{{ $sourceChannelLabel }}</span>
                                </span>
                            </div>
                            <h3 class="font-bold text-base text-gray-900 dark:text-white leading-snug">
                                {{ $ticket->title }}
                            </h3>
                        </div>

                        <div class="text-right text-[11px] text-gray-500 dark:text-gray-400">
                            <p class="font-semibold text-gray-800 dark:text-gray-200">{{ $ticket->reporter_display_name }}
                            </p>
                            <p>{{ $ticket->created_at->translatedFormat('d M Y, H:i') }}</p>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center gap-2 text-[11px]">
                            <span
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-gray-50 dark:bg-gray-800/80 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 font-semibold">
                                <i data-lucide="folder" class="w-3 h-3 text-gray-400"></i>
                                {{ $ticket->category }}
                            </span>
                            <span
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-gray-50 dark:bg-gray-800/80 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 font-medium">
                                <i data-lucide="tag" class="w-3 h-3 text-gray-400"></i>
                                {{ $ticket->service_item }}
                            </span>
                        </div>

                        <div
                            class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-800/60 border border-gray-200/80 dark:border-gray-700/60 text-sm text-gray-800 dark:text-gray-200 leading-relaxed">
                            {!! nl2br(e($ticket->description)) !!}
                        </div>

                        @if ($ticket->attachment)
                            <div>
                                <a href="{{ asset('storage/' . $ticket->attachment) }}" target="_blank"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-telkom-50 dark:bg-telkom-950/40 text-telkom-700 dark:text-telkom-300 border border-telkom-200 dark:border-telkom-900 text-xs font-semibold hover:bg-telkom-100 dark:hover:bg-telkom-900/50 transition">
                                    <i data-lucide="paperclip" class="w-3.5 h-3.5"></i>
                                    <span>Lihat Lampiran Keluhan</span>
                                </a>
                            </div>
                        @endif
                    </div>

                    @if ($lunaMessages->isNotEmpty())
                        <!-- Embedded Luna AI Triage / Intake Box inside Complaint Card -->
                        <div class="pt-4 border-t border-gray-100 dark:border-gray-800 space-y-3">
                            <div class="flex items-center gap-2">
                                <div
                                    class="w-7 h-7 rounded-xl bg-telkom-50 dark:bg-telkom-950/60 text-telkom-600 dark:text-telkom-400 flex items-center justify-center border border-telkom-200 dark:border-telkom-900 shrink-0">
                                    <i data-lucide="bot" class="w-4 h-4"></i>
                                </div>
                                <span class="font-bold text-xs text-telkom-700 dark:text-telkom-300">
                                    Analisis & Respon Awal Luna AI
                                </span>
                                <span
                                    class="text-[9px] px-1.5 py-0.5 rounded bg-telkom-100 dark:bg-telkom-900 text-telkom-700 dark:text-telkom-300 font-semibold">Asisten
                                    Virtual</span>
                            </div>

                            @foreach ($lunaMessages as $lunaMsg)
                                <div
                                    class="p-4 rounded-2xl bg-telkom-50/40 dark:bg-telkom-950/20 border border-telkom-200/70 dark:border-telkom-900/60 text-xs text-gray-800 dark:text-gray-200 leading-relaxed space-y-1">
                                    <div>{{ $lunaMsg->formattedMessage() }}</div>
                                    <span
                                        class="block text-[10px] text-gray-400 pt-1">{{ $lunaMsg->created_at->format('d M Y, H:i') }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Card #2: Human-to-Human Conversation Thread (Pelapor <-> Teknisi PIC) -->
                <div
                    class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-6">
                    <div
                        class="border-b border-gray-100 dark:border-gray-800 pb-4 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="font-bold text-base text-gray-900 dark:text-white flex items-center gap-2">
                                <i data-lucide="messages-square" class="w-5 h-5 text-telkom-600 dark:text-telkom-400"></i>
                                <span>Percakapan Pelapor & Teknisi</span>
                            </h3>
                            <p
                                class="text-[11px] text-gray-500 dark:text-gray-400 mt-1 flex flex-wrap items-center gap-1.5">
                                <span
                                    class="font-semibold text-gray-700 dark:text-gray-200">{{ $ticket->reporter_display_name }}</span>
                                <span class="text-gray-400">&harr;</span>
                                <span
                                    class="font-semibold {{ $ticket->assignee ? 'text-purple-600 dark:text-purple-400' : 'text-amber-600 dark:text-amber-400' }}">
                                    {{ $ticket->assignee?->name ?? 'Belum Ditugaskan' }}
                                </span>
                                @if ($ticket->collaborators->isNotEmpty())
                                    <span
                                        class="px-1.5 py-0.5 rounded-full bg-gray-100 dark:bg-gray-800 text-[10px] font-semibold text-gray-600 dark:text-gray-300"
                                        title="{{ $ticket->collaborators->pluck('name')->join(', ') }}">
                                        +{{ $ticket->collaborators->count() }} tim
                                    </span>
                                @endif
                            </p>
                        </div>
                        <span id="ticketMessageCount" class="text-xs text-gray-400">{{ $chatMessages->count() }} aktivitas</span>
                    </div>

                    <!-- Live Viewers / Agent Collision Prevention Bar -->
                    <div id="ticketPresenceBar"
                        class="hidden flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5 rounded-2xl bg-gray-50 dark:bg-gray-800/60 border border-gray-200/70 dark:border-gray-700/70 text-xs">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="inline-flex items-center gap-1.5 font-semibold text-gray-600 dark:text-gray-300">
                                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                <span>Sedang melihat:</span>
                            </span>
                            <div id="ticketPresenceChips" class="flex items-center gap-1.5 flex-wrap"></div>
                        </div>
                        <span id="ticketStaffCollisionWarning"
                            class="hidden inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-300 dark:border-amber-800">
                            <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                            <span>Teknisi lain sedang membuka tiket ini</span>
                        </span>
                    </div>

                    <!-- Messages List -->
                    <div id="ticketThreadContainer" class="space-y-4">
                        @forelse ($chatMessages as $msg)
                            @if ($msg->sender_type === 'system')
                                <!-- System Log Message -->
                                <div
                                    class="my-3 px-4 py-2.5 rounded-2xl bg-gray-50 dark:bg-gray-850/60 border border-gray-200/60 dark:border-gray-800 text-xs text-gray-600 dark:text-gray-400 text-center font-medium">
                                    {{ $msg->formattedMessage() }}
                                    <span
                                        class="block text-[10px] text-gray-400 mt-0.5">{{ $msg->created_at->format('d M Y, H:i') }}</span>
                                </div>
                            @elseif($msg->is_internal)
                                <!-- Internal Note (Staff Only) -->
                                @if ($isStaff)
                                    <div
                                        class="p-4 rounded-2xl bg-amber-50/90 dark:bg-amber-950/30 border border-amber-300 dark:border-amber-800 text-sm space-y-1.5 shadow-sm">
                                        <div
                                            class="flex items-center justify-between text-xs font-bold text-amber-800 dark:text-amber-300">
                                            <span class="flex items-center gap-1.5">
                                                <i data-lucide="lock" class="w-3.5 h-3.5"></i> Catatan Internal Khusus Staf
                                                (Oleh: {{ $msg->user?->name ?? 'Staf' }})
                                            </span>
                                            <span
                                                class="font-normal text-amber-600 dark:text-amber-400 text-[10px]">{{ $msg->created_at->diffForHumans() }}</span>
                                        </div>
                                        <p class="text-xs text-amber-900 dark:text-amber-200 leading-relaxed">
                                            {{ $msg->formattedMessage() }}</p>
                                    </div>
                                @endif
                            @else
                                @php
                                    $isStaffSender = $msg->sender_type === 'staff';
                                    $isOwnSide = $viewerIsReporter
                                        ? !$isStaffSender
                                        : ($isStaff
                                            ? $isStaffSender
                                            : !$isStaffSender);
                                    $senderName = $isStaffSender
                                        ? $msg->user?->name ?? 'Teknisi PuTI'
                                        : $ticket->reporter_display_name;
                                    $senderRoleBadge = $isStaffSender
                                        ? ($msg->user_id === $ticket->assigned_to
                                            ? 'Teknisi PIC'
                                            : 'Teknisi PuTI')
                                        : 'Pelapor';
                                @endphp

                                @if ($isOwnSide)
                                    <!-- Viewer's Own Side (Aligned Right) -->
                                    <div class="flex items-start justify-end gap-3 max-w-[88%] ml-auto">
                                        <div
                                            class="{{ $isStaffSender ? 'bg-purple-600 text-white' : 'bg-telkom-600 text-white' }} p-4 rounded-3xl rounded-tr-sm text-sm leading-relaxed shadow-md">
                                            <div
                                                class="flex items-center justify-between gap-3 mb-1 {{ $isStaffSender ? 'text-purple-100' : 'text-telkom-100' }} text-[10px]">
                                                <span class="font-bold flex items-center gap-1.5">
                                                    <span>{{ $senderName }}</span>
                                                    <span
                                                        class="text-[9px] px-1.5 py-0.5 rounded bg-white/20 text-white font-semibold">{{ $senderRoleBadge }}</span>
                                                </span>
                                                <span>{{ $msg->created_at->format('H:i') }}</span>
                                            </div>
                                            <p class="text-xs text-white leading-relaxed">{{ $msg->formattedMessage() }}</p>
                                            @if ($msg->attachment)
                                                <div
                                                    class="mt-2 pt-2 border-t {{ $isStaffSender ? 'border-purple-500' : 'border-telkom-500' }}">
                                                    <a href="{{ asset('storage/' . $msg->attachment) }}" target="_blank"
                                                        class="inline-flex items-center gap-1.5 text-xs text-white/90 hover:text-white underline">
                                                        <i data-lucide="paperclip" class="w-3.5 h-3.5"></i> Unduh Lampiran
                                                    </a>
                                                </div>
                                            @endif
                                        </div>
                                        <div
                                            class="w-9 h-9 rounded-2xl {{ $isStaffSender ? 'bg-purple-50 dark:bg-purple-950/60 text-purple-600 dark:text-purple-400 border border-purple-200 dark:border-purple-900' : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300' }} flex items-center justify-center shrink-0 mt-0.5">
                                            <i data-lucide="{{ $isStaffSender ? 'user-check' : 'user' }}"
                                                class="w-5 h-5"></i>
                                        </div>
                                    </div>
                                @else
                                    <!-- Counterparty Message (Aligned Left) -->
                                    <div class="flex items-start gap-3 max-w-[88%]">
                                        <div
                                            class="w-9 h-9 rounded-2xl {{ $isStaffSender ? 'bg-purple-50 dark:bg-purple-950/60 text-purple-600 dark:text-purple-400 border border-purple-200 dark:border-purple-900' : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700' }} flex items-center justify-center shrink-0 shadow-sm mt-0.5">
                                            <i data-lucide="{{ $isStaffSender ? 'user-check' : 'user' }}"
                                                class="w-5 h-5"></i>
                                        </div>
                                        <div
                                            class="{{ $isStaffSender ? 'bg-purple-50/50 dark:bg-purple-950/20 border-purple-200 dark:border-purple-900' : 'bg-gray-50 dark:bg-gray-800/80 border-gray-200 dark:border-gray-700' }} p-4 rounded-3xl rounded-tl-sm border text-sm text-gray-800 dark:text-gray-200 leading-relaxed shadow-sm">
                                            <div class="flex items-center gap-2 mb-1">
                                                <span
                                                    class="font-bold text-xs {{ $isStaffSender ? 'text-purple-700 dark:text-purple-300' : 'text-gray-900 dark:text-white' }}">{{ $senderName }}</span>
                                                <span
                                                    class="text-[9px] px-1.5 py-0.5 rounded {{ $isStaffSender ? 'bg-purple-100 dark:bg-purple-900 text-purple-700 dark:text-purple-300' : 'bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-200' }} font-semibold">{{ $senderRoleBadge }}</span>
                                                <span
                                                    class="text-[10px] text-gray-400 ml-auto">{{ $msg->created_at->format('H:i') }}</span>
                                            </div>
                                            <p class="text-xs text-gray-700 dark:text-gray-300 leading-relaxed">
                                                {{ $msg->formattedMessage() }}</p>
                                            @if ($msg->attachment)
                                                <div
                                                    class="mt-2 pt-2 border-t {{ $isStaffSender ? 'border-purple-100 dark:border-purple-900/60' : 'border-gray-200 dark:border-gray-700' }}">
                                                    <a href="{{ asset('storage/' . $msg->attachment) }}" target="_blank"
                                                        class="inline-flex items-center gap-1.5 text-xs {{ $isStaffSender ? 'text-purple-600 dark:text-purple-400' : 'text-telkom-600 dark:text-telkom-400' }} hover:underline">
                                                        <i data-lucide="paperclip" class="w-3.5 h-3.5"></i> Lihat Lampiran
                                                    </a>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            @endif
                        @empty
                            <div class="py-8 text-center text-xs text-gray-400 dark:text-gray-500">
                                @if ($ticket->assignee)
                                    Belum ada percakapan antara pelapor dan teknisi PIC. Mulai diskusi di bawah.
                                @else
                                    Belum ada percakapan. Diskusi akan terbuka setelah tiket ditugaskan ke teknisi PIC.
                                @endif
                            </div>
                        @endforelse
                    </div>

                    <!-- Live Typing Indicator -->
                    <div id="ticketTypingIndicator"
                        class="hidden flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400 px-1">
                        <span class="inline-flex gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-telkom-500 animate-bounce"></span>
                            <span
                                class="w-1.5 h-1.5 rounded-full bg-telkom-500 animate-bounce [animation-delay:120ms]"></span>
                            <span
                                class="w-1.5 h-1.5 rounded-full bg-telkom-500 animate-bounce [animation-delay:240ms]"></span>
                        </span>
                        <span id="ticketTypingText"></span>
                    </div>

                    <!-- Reply Box Form (Gated by Post-Assignment Rule) -->
                    @if ($ticket->isFinalStatus())
                        <div class="p-4 rounded-2xl bg-gray-100 dark:bg-gray-800 text-center text-xs text-gray-500">
                            Tiket ini telah {{ $ticket->status === 'finished' ? 'selesai ditangani' : 'dibatalkan' }}.
                            Tidak dapat menambahkan balasan baru.
                        </div>
                    @elseif (!$canReplyToChat)
                        <div
                            class="p-4 rounded-2xl bg-amber-50/80 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900 text-xs text-amber-800 dark:text-amber-300 flex items-start gap-3">
                            <i data-lucide="lock" class="w-4 h-4 shrink-0 mt-0.5 text-amber-600 dark:text-amber-400"></i>
                            <div class="space-y-0.5">
                                <p class="font-bold">Percakapan Belum Tersedia</p>
                                <p class="leading-relaxed">
                                    Percakapan antara pelapor dan teknisi baru dapat dimulai setelah tiket ditugaskan ke
                                    <strong>Teknisi PIC</strong>.
                                    @if ($canAssignTicket)
                                        Silakan tentukan Teknisi PIC melalui panel <strong>Penugasan Teknisi (PIC)</strong>
                                        di samping kanan.
                                    @endif
                                </p>
                            </div>
                        </div>
                    @else
                        <div class="pt-6 border-t border-gray-100 dark:border-gray-800">
                            <form action="{{ route('ticket.reply', $ticket) }}" method="POST"
                                enctype="multipart/form-data" class="space-y-4" x-data="{ submitting: false }"
                                @submit="if (submitting) { $event.preventDefault(); return; } submitting = true; setTimeout(() => submitting = false, 8000);">
                                @csrf

                                <div>
                                    <label for="message"
                                        class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                                        {{ $ticket->needsClarification() && !$ticket->assignee ? 'Kirim Klarifikasi Kendala' : 'Kirim Balasan / Tanggapan' }}
                                    </label>
                                    <textarea name="message" id="message" rows="3" required
                                        placeholder="{{ $ticket->needsClarification() && !$ticket->assignee ? 'Jelaskan lokasi atau detail tambahan kendala Anda...' : 'Ketik tanggapan Anda di sini...' }}"
                                        class="w-full px-4 py-3 rounded-2xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-telkom-500 transition leading-relaxed"></textarea>
                                </div>

                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <label
                                            class="cursor-pointer inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-xs text-gray-600 dark:text-gray-300 hover:bg-gray-100 transition">
                                            <i data-lucide="paperclip" class="w-3.5 h-3.5"></i>
                                            <span>Tambah Lampiran</span>
                                            <input type="file" name="attachment" class="hidden"
                                                accept=".jpg,.jpeg,.png,.webp,.heic,.heif,.pdf">
                                        </label>

                                        @if ($isStaff && $ticket->assignee)
                                            <label
                                                class="inline-flex items-center gap-1.5 text-xs text-amber-700 dark:text-amber-400 font-semibold cursor-pointer">
                                                <input type="checkbox" name="is_internal" value="1"
                                                    class="rounded text-amber-600 focus:ring-amber-500">
                                                <span>Catatan Internal (Privat)</span>
                                            </label>
                                        @endif
                                    </div>

                                    <button type="submit" :disabled="submitting"
                                        class="inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-2xl bg-telkom-600 hover:bg-telkom-700 disabled:opacity-60 disabled:cursor-not-allowed text-white text-xs font-semibold shadow-md active:scale-[0.98] transition duration-150">
                                        <i data-lucide="send" class="w-3.5 h-3.5"></i>
                                        <span x-text="submitting ? 'Mengirim...' : @js($ticket->needsClarification() && !$ticket->assignee ? 'Kirim Klarifikasi' : 'Kirim Pesan')">
                                            {{ $ticket->needsClarification() && !$ticket->assignee ? 'Kirim Klarifikasi' : 'Kirim Pesan' }}
                                        </span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    @endif

                </div>
            </div>

            <!-- Right Column: Sidebar Metadata & Controls (1 Col) -->
            <div class="space-y-6">

                <!-- Ticket Metadata Card -->
                <div
                    class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4">
                    <h3
                        class="font-bold text-sm text-gray-900 dark:text-white border-b border-gray-100 dark:border-gray-800 pb-3">
                        Informasi Tiket</h3>

                    <div class="space-y-3 text-xs">
                        <!-- Status -->
                        <div class="flex items-center justify-between">
                            <span class="text-gray-500">Status Saat Ini:</span>
                            @php
                                $badgeStyles = [
                                    'blue' =>
                                        'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-400 dark:border-blue-900',
                                    'amber' =>
                                        'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-400 dark:border-amber-900',
                                    'purple' =>
                                        'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/40 dark:text-purple-400 dark:border-purple-900',
                                    'orange' =>
                                        'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-950/40 dark:text-orange-400 dark:border-orange-900',
                                    'emerald' =>
                                        'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-400 dark:border-emerald-900',
                                    'rose' =>
                                        'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-400 dark:border-rose-900',
                                    'gray' =>
                                        'bg-gray-100 text-gray-700 border-gray-200 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-700',
                                ];
                                $badgeStyle = $badgeStyles[$ticket->user_status_color] ?? $badgeStyles['gray'];
                            @endphp
                            <span id="ticketStatusBadge"
                                class="inline-flex items-center px-2.5 py-1 rounded-full font-bold border {{ $badgeStyle }}">
                                {{ $ticket->user_status_label }}
                            </span>
                        </div>

                        <!-- Layanan -->
                        <div class="flex items-center justify-between">
                            <span class="text-gray-500">Layanan:</span>
                            <span
                                class="font-semibold text-gray-900 dark:text-white text-right">{{ $ticket->service_item }}</span>
                        </div>

                        <!-- Prioritas -->
                        <div class="flex items-center justify-between">
                            <span class="text-gray-500">Urgensi:</span>
                            <span
                                class="font-semibold capitalize text-gray-800 dark:text-gray-200">{{ $ticket->priority }}</span>
                        </div>

                        <!-- Lokasi -->
                        @if ($ticket->location)
                            <div class="flex items-center justify-between">
                                <span class="text-gray-500">Lokasi:</span>
                                <span
                                    class="font-semibold text-gray-900 dark:text-white text-right">{{ $ticket->location }}</span>
                            </div>
                        @endif

                        @if ($ticket->transferred_unit)
                            <div class="flex items-center justify-between">
                                <span class="text-gray-500">Unit Tujuan:</span>
                                <span
                                    class="font-semibold text-gray-900 dark:text-white text-right">{{ $ticket->transferred_unit }}</span>
                            </div>
                        @endif

                        <!-- Aset Inventaris Tertaut -->
                        @php
                            $linkedAssets = $ticket->linkedInventoryItems();
                            $linkedAssetIds = $linkedAssets->pluck('id')->all();
                        @endphp
                        @if ($linkedAssets->isNotEmpty())
                            <div class="pt-3 border-t border-gray-100 dark:border-gray-800 space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-500">
                                        Aset Inventaris Tertaut ({{ $linkedAssets->count() }}):
                                    </span>
                                </div>
                                <div class="space-y-2">
                                    @foreach ($linkedAssets as $linkedAsset)
                                        @php
                                            $resAction = $linkedAsset->pivot?->resolution_action
                                                ? \App\Enums\TicketAssetResolution::tryFrom(
                                                    $linkedAsset->pivot->resolution_action,
                                                )
                                                : null;
                                            $replacementItem = $linkedAsset->pivot?->replacement_inventory_item_id
                                                ? $replacementAssetsMap[
                                                        $linkedAsset->pivot->replacement_inventory_item_id
                                                    ] ?? null
                                                : null;
                                        @endphp
                                        <div
                                            class="p-2.5 rounded-xl bg-gray-50 dark:bg-gray-800/60 border border-gray-100 dark:border-gray-800 space-y-1.5">
                                            <div class="flex items-center justify-between gap-2">
                                                <a href="{{ route('inventory.show', $linkedAsset) }}"
                                                    class="font-mono font-bold text-purple-600 dark:text-purple-400 hover:underline">
                                                    {{ $linkedAsset->asset_code }}
                                                </a>
                                                <span
                                                    class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-semibold border {{ $linkedAsset->condition_badge_class }}">
                                                    {{ $linkedAsset->condition_label }}
                                                </span>
                                            </div>
                                            <p class="font-semibold text-gray-900 dark:text-white leading-snug">
                                                {{ $linkedAsset->name }}</p>
                                            <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                                <span
                                                    class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-semibold border {{ $linkedAsset->status_badge_class }}">
                                                    {{ $linkedAsset->status_label }}
                                                </span>
                                                @if ($resAction)
                                                    <span
                                                        class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-semibold border {{ $resAction->badgeClass() }}">
                                                        {{ $resAction->shortLabel() }}
                                                    </span>
                                                @endif
                                            </div>
                                            @if ($replacementItem)
                                                <p class="text-[11px] text-blue-700 dark:text-blue-300 font-medium pt-0.5">
                                                    Diganti oleh:
                                                    <a href="{{ route('inventory.show', $replacementItem) }}"
                                                        class="font-mono font-bold underline hover:text-blue-900 dark:hover:text-blue-100">
                                                        {{ $replacementItem->asset_code }}
                                                    </a>
                                                    ({{ $replacementItem->name }})
                                                </p>
                                            @endif

                                            @if ($isStaff && !$ticket->isFinalStatus())
                                                @php
                                                    $currentAssetAction = $linkedAsset->pivot?->resolution_action
                                                        ?: ($linkedAsset->condition === \App\Enums\InventoryCondition::Maintenance->value ? 'in_progress' : 'damaged');
                                                @endphp
                                                <div class="pt-1.5 border-t border-gray-200/70 dark:border-gray-700/60"
                                                    x-data="{ open: false, action: @js($currentAssetAction), submitting: false }">
                                                    <button type="button" @click="open = !open"
                                                        class="inline-flex items-center gap-1 text-[11px] font-semibold text-purple-600 dark:text-purple-400 hover:underline">
                                                        <i data-lucide="sliders-horizontal" class="w-3 h-3"></i>
                                                        <span x-text="open ? 'Tutup Ubah Status Aset' : 'Ubah Status Aset'">Ubah Status Aset</span>
                                                    </button>

                                                    <form x-show="open" x-cloak
                                                        action="{{ route('ticket.update-asset-outcome', [$ticket, $linkedAsset]) }}"
                                                        method="POST"
                                                        class="mt-2 space-y-2 pt-2 border-t border-dashed border-gray-200 dark:border-gray-700"
                                                        @submit="if (submitting) { $event.preventDefault(); return; } submitting = true; setTimeout(() => submitting = false, 8000);">
                                                        @csrf
                                                        @method('PATCH')

                                                        <div>
                                                            <select name="action" data-no-select2 x-model="action"
                                                                class="w-full px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-[11px] font-medium">
                                                                <option value="in_progress">Dalam Perbaikan (Maintenance)</option>
                                                                <option value="repaired">Diperbaiki (Normal Kembali)</option>
                                                                <option value="damaged">Rusak / Bermasalah</option>
                                                                <option value="needs_procurement">Rusak — Perlu Pengadaan / Beli Baru</option>
                                                                <option value="replaced">Diganti Aset Inventaris Lain</option>
                                                            </select>
                                                        </div>

                                                        <div x-show="action === 'replaced'" x-cloak>
                                                            <select name="replacement_inventory_item_id"
                                                                :disabled="action !== 'replaced'"
                                                                placeholder="Pilih aset pengganti..."
                                                                class="w-full px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-[11px]">
                                                                <option value="">-- Pilih Aset Pengganti --</option>
                                                                @foreach ($replacementCandidates ?? [] as $candidate)
                                                                    @if ($candidate->id !== $linkedAsset->id)
                                                                        <option value="{{ $candidate->id }}"
                                                                            data-selection-label="{{ $candidate->asset_code }}"
                                                                            {{ (int) ($linkedAsset->pivot?->replacement_inventory_item_id ?? 0) === (int) $candidate->id ? 'selected' : '' }}>
                                                                            {{ $candidate->asset_code }} — {{ $candidate->name }} ({{ $candidate->status_label }})
                                                                        </option>
                                                                    @endif
                                                                @endforeach
                                                            </select>
                                                        </div>

                                                        <input type="text" name="note" maxlength="500"
                                                            placeholder="Catatan singkat (opsional)..."
                                                            class="w-full px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-[11px]">

                                                        <button type="submit" :disabled="submitting"
                                                            class="w-full py-1.5 rounded-lg bg-purple-600 hover:bg-purple-700 disabled:opacity-60 text-white text-[11px] font-semibold active:scale-[0.98] transition duration-150">
                                                            <span x-text="submitting ? 'Menyimpan...' : 'Simpan Status Aset'">Simpan Status Aset</span>
                                                        </button>
                                                    </form>
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <!-- Pelapor -->
                        <div class="pt-3 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between">
                            <span class="text-gray-500">Pelapor:</span>
                            <span
                                class="font-semibold text-gray-900 dark:text-white">{{ $ticket->reporter_display_name }}</span>
                        </div>

                        <!-- Teknisi -->
                        <div class="flex items-center justify-between">
                            <span class="text-gray-500">Teknisi PIC:</span>
                            <span id="ticketAssigneeName" class="font-semibold text-telkom-600 dark:text-telkom-400">
                                {{ $ticket->assignee?->name ?? 'Belum Ditugaskan' }}
                            </span>
                        </div>
                        <div id="ticketTeamRow"
                            class="flex items-start justify-between gap-3 {{ $ticket->collaborators->isEmpty() ? 'hidden' : '' }}">
                            <span class="text-gray-500 shrink-0">Anggota Tim:</span>
                            <span id="ticketTeamMembers"
                                class="text-right font-medium text-gray-800 dark:text-gray-200 text-[11px] leading-snug">
                                {{ $ticket->collaborators->pluck('name')->join(', ') }}
                            </span>
                        </div>

                        <!-- SLA Target -->
                        @if ($ticket->sla_due_at)
                            <div class="pt-3 border-t border-gray-100 dark:border-gray-800">
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-500">Target Sesuai SLA:</span>
                                    <span
                                        class="font-semibold {{ $ticket->sla_due_at->isPast() && !in_array($ticket->status, ['finished', 'canceled', 'failed']) ? 'text-red-500' : 'text-gray-700 dark:text-gray-300' }}">
                                        {{ $ticket->sla_due_at->format('d M, H:i') }}
                                    </span>
                                </div>
                                @if ($ticket->sla_paused_at)
                                    <p class="text-[10px] text-amber-600 mt-1 flex items-center gap-1">
                                        <i data-lucide="pause-circle" class="w-3 h-3"></i> Timer SLA sedang dijeda
                                    </p>
                                @endif
                            </div>
                        @endif
                    </div>

                    <!-- Reporter Self-Cancel Action (Only for Ticket Owner while status === 'open') -->
                    @if (auth()->id() === $ticket->user_id && $ticket->status === 'open')
                        <div class="pt-3 border-t border-gray-100 dark:border-gray-800">
                            <button type="button"
                                onclick="document.getElementById('modalSelfCancel').classList.remove('hidden')"
                                class="w-full py-2 rounded-xl border border-rose-200 dark:border-rose-900 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 text-xs font-semibold transition flex items-center justify-center gap-1.5">
                                <i data-lucide="x-circle" class="w-3.5 h-3.5"></i>
                                <span>Batalkan Tiket Saya</span>
                            </button>
                        </div>
                    @endif


                    <!-- Manual Override Trigger -->
                    <div class="pt-3 border-t border-gray-100 dark:border-gray-800 space-y-2">
                        <button type="button"
                            onclick="document.getElementById('modalOverride').classList.remove('hidden')"
                            class="w-full py-2 rounded-xl border border-amber-300 dark:border-amber-800 text-amber-700 dark:text-amber-400 hover:bg-amber-50 dark:hover:bg-amber-950/40 text-xs font-semibold transition flex items-center justify-center gap-1.5">
                            <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                            <span>Manual Override Wewenang</span>
                        </button>
                    </div>
                </div>

                <!-- Technician Actions (Staff Only) -->
                @if ($isStaff)
                    @php
                        $nextStatuses = $ticket->allowedNextStatuses();
                        $defaultNext = $nextStatuses[0]->value ?? $ticket->status;
                    @endphp
                    <div
                        class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4">
                        <h3
                            class="font-bold text-sm text-purple-700 dark:text-purple-400 border-b border-gray-100 dark:border-gray-800 pb-3 flex items-center gap-1.5">
                            <i data-lucide="shield" class="w-4 h-4"></i>
                            <span>Kontrol Teknisi PuTI</span>
                        </h3>

                        @if ($canAssignTicket && !$ticket->isFinalStatus())
                            <!-- Manual Technician & Team Assignment Form (Super Admin, Unit Head, or Current PIC) -->
                            @php
                                $selectedCollaboratorIds = collect(
                                    old('team_member_ids', $ticket->collaborators->pluck('id')->all()),
                                )
                                    ->map(fn($id) => (int) $id)
                                    ->all();
                            @endphp
                            <div class="pb-4 border-b border-gray-100 dark:border-gray-800 space-y-2.5">
                                <form action="{{ route('ticket.assign', $ticket) }}" method="POST" class="space-y-3"
                                    x-data="{ submitting: false }"
                                    @submit="if (submitting) { $event.preventDefault(); return; } submitting = true; setTimeout(() => submitting = false, 8000);">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="sync_team" value="1">

                                    <div class="space-y-1">
                                        <label for="assigned_to"
                                            class="block text-xs font-semibold text-gray-700 dark:text-gray-300">
                                            Penugasan Teknisi (PIC)
                                        </label>
                                        <select name="assigned_to" id="assigned_to" placeholder="Pilih teknisi PIC..."
                                            class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-xs">
                                            <option value="">-- Belum Ditugaskan --</option>
                                            @foreach ($assignablePicStaff ?? [] as $tech)
                                                <option value="{{ $tech->id }}"
                                                    data-selection-label="{{ $tech->name }}"
                                                    {{ (int) old('assigned_to', $ticket->assigned_to) === (int) $tech->id ? 'selected' : '' }}>
                                                    {{ $tech->name }}
                                                    @if ($tech->unit?->name)
                                                        ({{ $tech->unit->name }})
                                                    @endif
                                                    — {{ $tech->is_present_today ? 'Hadir Hari Ini' : 'Belum Absen' }}
                                                    ({{ $tech->active_tickets_count }} aktif)
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="space-y-1.5">
                                        <span class="block text-xs font-semibold text-gray-700 dark:text-gray-300">
                                            Anggota Tim Kolaborator
                                        </span>
                                        <div
                                            class="max-h-36 overflow-y-auto rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/70 divide-y divide-gray-100 dark:divide-gray-800">
                                            @foreach ($assignableStaff ?? [] as $memberOption)
                                                <label
                                                    class="flex items-center justify-between gap-2 px-2.5 py-1.5 text-[11px] cursor-pointer hover:bg-white dark:hover:bg-gray-800 transition">
                                                    <span class="flex items-center gap-2 min-w-0">
                                                        <input type="checkbox" name="team_member_ids[]"
                                                            value="{{ $memberOption->id }}"
                                                            {{ in_array((int) $memberOption->id, $selectedCollaboratorIds, true) ? 'checked' : '' }}
                                                            class="rounded border-gray-300 dark:border-gray-600 text-telkom-600 focus:ring-telkom-500">
                                                        <span class="truncate font-medium text-gray-800 dark:text-gray-200">
                                                            {{ $memberOption->name }}
                                                        </span>
                                                        @if (!($memberOption->can_be_pic ?? true))
                                                            <span
                                                                class="px-1.5 py-0.5 rounded bg-gray-200 dark:bg-gray-700 text-[9px] font-bold text-gray-600 dark:text-gray-300 shrink-0">
                                                                Non-PIC
                                                            </span>
                                                        @endif
                                                    </span>
                                                    <span class="text-[10px] text-gray-400 shrink-0">
                                                        {{ $memberOption->active_tickets_count }} aktif
                                                    </span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>

                                    <button type="submit" :disabled="submitting"
                                        class="w-full py-2 rounded-xl bg-telkom-600 hover:bg-telkom-700 disabled:opacity-60 disabled:cursor-not-allowed text-white font-semibold text-xs shadow-sm active:scale-[0.98] transition duration-150">
                                        <span x-text="submitting ? 'Menyimpan...' : 'Simpan PIC & Tim'">Simpan PIC &
                                            Tim</span>
                                    </button>
                                </form>

                                @if ($ticket->collaborators->isNotEmpty())
                                    <div class="pt-1 space-y-1.5">
                                        <span class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400">
                                            Tim Aktif Saat Ini:
                                        </span>
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach ($ticket->collaborators as $member)
                                                <form action="{{ route('ticket.team.remove', [$ticket, $member]) }}"
                                                    method="POST" class="inline-flex" x-data="{ removing: false }"
                                                    @submit="if (removing) { $event.preventDefault(); return; } removing = true;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" :disabled="removing"
                                                        title="Hapus {{ $member->name }} dari tim"
                                                        class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-gray-100 hover:bg-rose-50 dark:bg-gray-800 dark:hover:bg-rose-950/40 text-[11px] font-semibold text-gray-700 hover:text-rose-700 dark:text-gray-300 dark:hover:text-rose-300 border border-gray-200 dark:border-gray-700 transition">
                                                        <span>{{ $member->name }}</span>
                                                        <i data-lucide="x" class="w-3 h-3"></i>
                                                    </button>
                                                </form>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                @if (auth()->id() !== $ticket->assigned_to && (auth()->user()?->canBeTicketPic() ?? true))
                                    <form action="{{ route('ticket.assign', $ticket) }}" method="POST"
                                        x-data="{ submitting: false }"
                                        @submit="if (submitting) { $event.preventDefault(); return; } submitting = true; setTimeout(() => submitting = false, 8000);">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="assigned_to" value="{{ auth()->id() }}">
                                        <button type="submit" :disabled="submitting"
                                            class="w-full py-1.5 rounded-xl border border-telkom-200 dark:border-telkom-800 text-telkom-700 dark:text-telkom-300 hover:bg-telkom-50 dark:hover:bg-telkom-950/40 disabled:opacity-60 disabled:cursor-not-allowed text-xs font-semibold active:scale-[0.98] transition duration-150 flex items-center justify-center gap-1.5">
                                            <i data-lucide="user-check" class="w-3.5 h-3.5"></i>
                                            <span x-text="submitting ? 'Memproses...' : 'Ambil Sendiri'">Ambil
                                                Sendiri</span>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endif

                        @if (empty($nextStatuses))
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                Tiket berstatus <strong>{{ $ticket->user_status_label }}</strong> bersifat final dan tidak
                                dapat diubah lagi.
                            </p>
                        @else
                            <!-- Update Status Form -->
                            <form action="{{ route('ticket.update-status', $ticket) }}" method="POST" class="space-y-3"
                                x-data="{ selectedStatus: '{{ old('status', $defaultNext) }}', cancelReason: '{{ old('cancel_reason', 'transferred_unit') }}', submitting: false }"
                                @submit="if (submitting) { $event.preventDefault(); return; } submitting = true; setTimeout(() => submitting = false, 8000);">
                                @csrf
                                @method('PATCH')

                                <div>
                                    <label for="status"
                                        class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                                        Ubah Status Pengerjaan
                                    </label>
                                    <select name="status" id="status" x-model="selectedStatus"
                                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-xs font-medium">
                                        @foreach ($nextStatuses as $nextStatus)
                                            <option value="{{ $nextStatus->value }}">{{ $nextStatus->label() }}
                                                ({{ ucfirst(str_replace('_', ' ', $nextStatus->value)) }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- Redirected: Central Ticket Reference -->
                                <div x-show="selectedStatus === 'redirected'" x-cloak>
                                    <label for="central_ticket_ref"
                                        class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                                        No. Rujukan Helpdesk Pusat (Opsional)
                                    </label>
                                    <input type="text" name="central_ticket_ref" id="central_ticket_ref"
                                        value="{{ old('central_ticket_ref', $ticket->central_ticket_ref) }}"
                                        placeholder="PST-2026-xxx"
                                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-xs font-mono">
                                </div>

                                <!-- Canceled: Reason & Transferred Campus Unit -->
                                <div x-show="selectedStatus === 'canceled'" x-cloak class="space-y-3">
                                    <div>
                                        <label for="cancel_reason"
                                            class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                                            Alasan Pembatalan <span class="text-red-500">*</span>
                                        </label>
                                        <select name="cancel_reason" id="cancel_reason" x-model="cancelReason"
                                            class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-xs font-medium">
                                            <option value="transferred_unit">Dialihkan ke Unit Lain di Kampus</option>
                                            <option value="user_withdrawn">Dibatalkan / Diselesaikan Pelapor</option>
                                        </select>
                                    </div>

                                    <div x-show="cancelReason === 'transferred_unit'" x-cloak>
                                        <label for="transferred_unit"
                                            class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                                            Nama Unit Kampus Tujuan <span class="text-red-500">*</span>
                                        </label>
                                        <input type="text" name="transferred_unit" id="transferred_unit"
                                            value="{{ old('transferred_unit', $ticket->transferred_unit) }}"
                                            placeholder="Contoh: Logistik / Sarpras / BAA / Keuangan"
                                            class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-xs">
                                    </div>
                                </div>

                                @if ($linkedAssets->isNotEmpty())
                                    <!-- Per-Asset Resolution Outcomes when Finishing or Failing Ticket -->
                                    <div x-show="selectedStatus === 'finished' || selectedStatus === 'failed'" x-cloak
                                        class="p-3 rounded-2xl bg-gray-50 dark:bg-gray-800/70 border border-gray-200 dark:border-gray-700 space-y-3">
                                        <p
                                            class="text-[11px] font-bold uppercase tracking-wider text-purple-700 dark:text-purple-300">
                                            Tindak Lanjut Aset Inventaris
                                        </p>

                                        @foreach ($linkedAssets as $linkedAsset)
                                            @php
                                                $oldAction = old(
                                                    "asset_outcomes.{$linkedAsset->id}.action",
                                                    $linkedAsset->pivot?->resolution_action,
                                                );
                                                $oldReplacementId = old(
                                                    "asset_outcomes.{$linkedAsset->id}.replacement_inventory_item_id",
                                                    $linkedAsset->pivot?->replacement_inventory_item_id,
                                                );
                                            @endphp
                                            <div class="p-2.5 rounded-xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 space-y-2"
                                                x-data="{
                                                    action: @js($oldAction ?: ''),
                                                    manualPicked: @js((bool) $oldAction),
                                                    init() {
                                                        if (!this.action) {
                                                            this.action = this.selectedStatus === 'failed' ? 'needs_procurement' : 'repaired';
                                                        }
                                                        this.$watch('selectedStatus', (val) => {
                                                            if (!this.manualPicked) {
                                                                this.action = val === 'failed' ? 'needs_procurement' : 'repaired';
                                                            }
                                                        });
                                                    }
                                                }">
                                                <div class="flex items-center justify-between gap-2 text-[11px]">
                                                    <span class="font-mono font-bold text-purple-600 dark:text-purple-400">
                                                        {{ $linkedAsset->asset_code }}
                                                    </span>
                                                    <span class="text-gray-600 dark:text-gray-300 truncate font-medium">
                                                        {{ $linkedAsset->name }}
                                                    </span>
                                                </div>

                                                <div>
                                                    <label for="asset_outcome_action_{{ $linkedAsset->id }}"
                                                        class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">
                                                        Keputusan Akhir Aset
                                                    </label>
                                                    <select name="asset_outcomes[{{ $linkedAsset->id }}][action]"
                                                        id="asset_outcome_action_{{ $linkedAsset->id }}" data-no-select2
                                                        x-model="action" @change="manualPicked = true"
                                                        :disabled="selectedStatus !== 'finished' && selectedStatus !== 'failed'"
                                                        class="w-full px-2.5 py-1.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-xs">
                                                        @foreach (\App\Enums\TicketAssetResolution::cases() as $resolutionCase)
                                                            <option value="{{ $resolutionCase->value }}">
                                                                {{ $resolutionCase->label() }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>

                                                <div x-show="action === 'replaced'" x-cloak class="space-y-1">
                                                    <label for="asset_outcome_replacement_{{ $linkedAsset->id }}"
                                                        class="block text-[11px] font-semibold text-blue-700 dark:text-blue-300">
                                                        Pilih Aset Pengganti <span class="text-red-500">*</span>
                                                    </label>
                                                    <select
                                                        name="asset_outcomes[{{ $linkedAsset->id }}][replacement_inventory_item_id]"
                                                        id="asset_outcome_replacement_{{ $linkedAsset->id }}"
                                                        placeholder="Pilih aset cadangan / tersedia..."
                                                        :disabled="(selectedStatus !== 'finished' &&
                                                            selectedStatus !== 'failed') || action !== 'replaced'"
                                                        class="w-full px-2.5 py-1.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-xs">
                                                        <option value="">-- Pilih Aset Pengganti --</option>
                                                        @foreach ($replacementCandidates ?? [] as $candidate)
                                                            @if ($candidate->id !== $linkedAsset->id)
                                                                <option value="{{ $candidate->id }}"
                                                                    data-selection-label="{{ $candidate->asset_code }}"
                                                                    {{ (string) $oldReplacementId === (string) $candidate->id ? 'selected' : '' }}>
                                                                    {{ $candidate->asset_code }} —
                                                                    {{ $candidate->name }}
                                                                    ({{ $candidate->status_label }})
                                                                </option>
                                                            @endif
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                <!-- Status Note (Required for Failed, Optional for others) -->
                                <div>
                                    <label for="status_note"
                                        class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                                        Catatan Status <span x-show="selectedStatus === 'failed'"
                                            class="text-red-500">*</span>
                                    </label>
                                    <textarea name="status_note" id="status_note" rows="2"
                                        placeholder="Tambahkan catatan penanganan atau alasan gagal..."
                                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-xs">{{ old('status_note') }}</textarea>
                                </div>

                                <button type="submit" :disabled="submitting"
                                    class="w-full py-2 rounded-xl bg-purple-600 hover:bg-purple-700 disabled:opacity-60 disabled:cursor-not-allowed text-white font-semibold text-xs shadow-sm active:scale-[0.98] transition duration-150">
                                    <span x-text="submitting ? 'Menyimpan...' : 'Simpan Perubahan Status'">Simpan Perubahan
                                        Status</span>
                                </button>
                            </form>
                        @endif

                        <!-- Link Inventory Asset Form -->
                        <div class="pt-3 border-t border-gray-100 dark:border-gray-800">
                            <form action="{{ route('ticket.link-inventory', $ticket) }}" method="POST"
                                class="space-y-3">
                                @csrf
                                @method('PATCH')
                                <div class="space-y-1.5">
                                    <label for="link_inventory_item_ids"
                                        class="block text-xs font-semibold text-gray-700 dark:text-gray-300">
                                        Sinkronisasi Aset Inventaris
                                    </label>
                                    <select name="inventory_item_ids[]" id="link_inventory_item_ids" multiple
                                        placeholder="Pilih satu atau lebih aset inventaris..."
                                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-xs">
                                        @foreach ($inventoryItems ?? [] as $asset)
                                            <option value="{{ $asset->id }}"
                                                data-selection-label="{{ $asset->asset_code }}"
                                                title="{{ $asset->asset_code }} — {{ $asset->name }} ({{ $asset->condition_label }})"
                                                {{ in_array($asset->id, $linkedAssetIds ?? [], true) ? 'selected' : '' }}>
                                                {{ $asset->asset_code }} — {{ $asset->name }}
                                                ({{ $asset->condition_label }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="submit"
                                    class="w-full py-2 rounded-xl border border-purple-200 dark:border-purple-800 text-purple-700 dark:text-purple-300 hover:bg-purple-50 dark:hover:bg-purple-950/40 text-xs font-semibold transition">
                                    Simpan Tautan Aset
                                </button>
                            </form>
                        </div>
                    </div>
                @endif

                <!-- SLA Audit Logs -->
                @if ($ticket->slaLogs->isNotEmpty())
                    <div
                        class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-3">
                        <h3
                            class="font-bold text-xs uppercase tracking-wider text-gray-500 border-b border-gray-100 dark:border-gray-800 pb-2">
                            Riwayat Jeda SLA (Audit Log)
                        </h3>
                        <div class="space-y-2 text-xs">
                            @foreach ($ticket->slaLogs as $log)
                                <div
                                    class="p-2.5 rounded-xl bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-750">
                                    <p class="font-semibold text-gray-800 dark:text-gray-200">{{ $log->reason }}</p>
                                    <div class="text-[10px] text-gray-500 mt-1 flex items-center justify-between">
                                        <span>Mulai: {{ $log->paused_at->format('d/m H:i') }}</span>
                                        @if ($log->resumed_at)
                                            <span
                                                class="text-emerald-600 font-bold">+{{ round($log->duration_minutes / 60, 1) }}
                                                jam</span>
                                        @else
                                            <span class="text-amber-600 font-bold animate-pulse">Masih Berjalan</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

            </div>

        </div>

    </div>

    <!-- Modal Reporter Self-Cancel (Owner Only while Open) -->
    @if (auth()->id() === $ticket->user_id && $ticket->status === 'open')
        <div id="modalSelfCancel"
            class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div
                class="bg-white dark:bg-gray-900 w-full max-w-md rounded-3xl border border-gray-200 dark:border-gray-800 p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3">
                    <h3 class="font-bold text-base text-gray-900 dark:text-white flex items-center gap-2">
                        <i data-lucide="x-circle" class="w-4 h-4 text-rose-600"></i>
                        <span>Batalkan Tiket Bantuan</span>
                    </h3>
                    <button type="button" onclick="document.getElementById('modalSelfCancel').classList.add('hidden')"
                        class="text-gray-400 hover:text-gray-600">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form action="{{ route('ticket.cancel', $ticket) }}" method="POST" class="space-y-4 text-xs">
                    @csrf
                    @method('PATCH')

                    <p class="text-gray-600 dark:text-gray-400 leading-relaxed">
                        Apakah kendala Anda sudah teratasi sendiri? Tiket yang dibatalkan bersifat final dan tidak akan
                        ditindaklanjuti oleh teknisi.
                    </p>

                    <div>
                        <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Alasan Pembatalan
                            (Opsional)</label>
                        <textarea name="status_note" rows="3"
                            placeholder="Contoh: Sudah berhasil login kembali setelah restart perangkat..."
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-xs"></textarea>
                    </div>

                    <div class="pt-3 border-t border-gray-100 dark:border-gray-800 flex items-center justify-end gap-2">
                        <button type="button"
                            onclick="document.getElementById('modalSelfCancel').classList.add('hidden')"
                            class="px-4 py-2 rounded-xl border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-400 font-semibold hover:bg-gray-50">
                            Kembali
                        </button>
                        <button type="submit"
                            class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-semibold shadow-sm">
                            Ya, Batalkan Tiket
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Modal Manual Override Scope (Staff Only) -->
    @if ($isStaff && !$ticket->isFinalStatus())
        <div id="modalOverride"
            class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div
                class="bg-white dark:bg-gray-900 w-full max-w-md rounded-3xl border border-gray-200 dark:border-gray-800 p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3">
                    <h3 class="font-bold text-base text-gray-900 dark:text-white flex items-center gap-2">
                        <i data-lucide="refresh-cw" class="w-4 h-4 text-amber-600"></i>
                        <span>Manual Override Wewenang</span>
                    </h3>
                    <button type="button" onclick="document.getElementById('modalOverride').classList.add('hidden')"
                        class="text-gray-400 hover:text-gray-600">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form action="{{ route('ticket.override-scope', $ticket) }}" method="POST" class="space-y-4 text-xs">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Pilih Arah Pengalihan
                            Wewenang</label>
                        <select name="scope" required
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-xs">
                            <option value="escalated_central"
                                {{ $ticket->scope !== 'escalated_central' ? 'selected' : '' }}>
                                Alihkan ke Koordinasi Sistem Terpusat (Bandung)
                            </option>
                            <option value="internal_surabaya"
                                {{ $ticket->scope === 'escalated_central' ? 'selected' : '' }}>
                                Tarik Kembali untuk Penanganan Lokal (Surabaya)
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">No. Rujukan Helpdesk Pusat
                            (Jika Ada)</label>
                        <input type="text" name="central_ticket_ref" value="{{ $ticket->central_ticket_ref }}"
                            placeholder="PST-xxxx"
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-xs font-mono">
                    </div>

                    <div>
                        <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Catatan Alasan Pengalihan
                            <span class="text-red-500">*</span></label>
                        <textarea name="override_notes" rows="3" required
                            placeholder="Jelaskan alasan pengalihan wewenang berdasarkan temuan teknis lapangan..."
                            class="w-full px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-xs"></textarea>
                    </div>

                    <div class="pt-3 border-t border-gray-100 dark:border-gray-800 flex items-center justify-end gap-2">
                        <button type="button" onclick="document.getElementById('modalOverride').classList.add('hidden')"
                            class="px-4 py-2 rounded-xl border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-400 font-semibold hover:bg-gray-50">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-semibold shadow-sm">
                            Simpan Override
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @push('scripts')
        <script>
            window.SimassActiveTicketId = @js($ticket->id);

            document.addEventListener('DOMContentLoaded', () => {
                if (!window.SimassRealtime) return;

                const ticketId = @js($ticket->id);
                const isStaff = @js($isStaff);
                const threadContainer = document.getElementById('ticketThreadContainer');
                const countEl = document.getElementById('ticketMessageCount');
                const statusBadge = document.getElementById('ticketStatusBadge');
                const assigneeNameEl = document.getElementById('ticketAssigneeName');
                const teamRowEl = document.getElementById('ticketTeamRow');
                const teamMembersEl = document.getElementById('ticketTeamMembers');

                const renderedMessageIds = new Set(@js($ticket->messages->pluck('id')->all()));
                let currentMessageCount = {{ $chatMessages->count() }};

                const badgeStyles = {
                    blue: 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-400 dark:border-blue-900',
                    amber: 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-400 dark:border-amber-900',
                    purple: 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/40 dark:text-purple-400 dark:border-purple-900',
                    orange: 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-950/40 dark:text-orange-400 dark:border-orange-900',
                    emerald: 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-400 dark:border-emerald-900',
                    rose: 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-400 dark:border-rose-900',
                    gray: 'bg-gray-100 text-gray-700 border-gray-200 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-700',
                };

                function isSafeUrl(url) {
                    return typeof url === 'string' && (url.startsWith('/') || url.startsWith('http://') || url
                        .startsWith('https://'));
                }

                // message_html dibuat server (TicketMessage::formattedMessage) dan sudah di-escape.
                function appendMessage(target, msg) {
                    if (typeof msg.message_html === 'string') target.insertAdjacentHTML('beforeend', msg.message_html);
                    else appendMultilineText(target, msg.message);
                }

                function appendMultilineText(target, text) {
                    const lines = String(text ?? '').split(/\r?\n/);
                    lines.forEach((line, idx) => {
                        if (idx > 0) target.appendChild(document.createElement('br'));
                        target.appendChild(document.createTextNode(line));
                    });
                }

                function makeIcon(name, className) {
                    const icon = document.createElement('i');
                    icon.setAttribute('data-lucide', name);
                    icon.className = className;
                    return icon;
                }

                function buildAttachmentBlock(url, borderClass, linkClass, labelText) {
                    const wrap = document.createElement('div');
                    wrap.className = `mt-2 pt-2 border-t ${borderClass}`;
                    const link = document.createElement('a');
                    link.href = url;
                    link.target = '_blank';
                    link.rel = 'noopener noreferrer';
                    link.className = linkClass;
                    link.appendChild(makeIcon('paperclip', 'w-3.5 h-3.5'));
                    link.appendChild(document.createTextNode(' ' + labelText));
                    wrap.appendChild(link);
                    return wrap;
                }

                function buildMessageElement(msg) {
                    const timeHuman = msg.created_at_human || '';
                    const timeFull = msg.created_at_full || timeHuman;
                    const senderName = msg.sender_name || 'Sistem';

                    if (msg.sender_type === 'system') {
                        const div = document.createElement('div');
                        div.className =
                            'my-3 px-4 py-2.5 rounded-2xl bg-gray-50 dark:bg-gray-850/60 border border-gray-200/60 dark:border-gray-800 text-xs text-gray-600 dark:text-gray-400 text-center font-medium';
                        appendMessage(div, msg);
                        const ts = document.createElement('span');
                        ts.className = 'block text-[10px] text-gray-400 mt-0.5';
                        ts.textContent = timeFull;
                        div.appendChild(ts);
                        return div;
                    }

                    if (msg.is_internal) {
                        if (!isStaff) return null;
                        const card = document.createElement('div');
                        card.className =
                            'p-4 rounded-2xl bg-amber-50/90 dark:bg-amber-950/30 border border-amber-300 dark:border-amber-800 text-sm space-y-1.5 shadow-sm';

                        const header = document.createElement('div');
                        header.className =
                            'flex items-center justify-between text-xs font-bold text-amber-800 dark:text-amber-300';

                        const left = document.createElement('span');
                        left.className = 'flex items-center gap-1.5';
                        left.appendChild(makeIcon('lock', 'w-3.5 h-3.5'));
                        left.appendChild(document.createTextNode(
                        ` Catatan Internal Khusus Staf (Oleh: ${senderName})`));

                        const right = document.createElement('span');
                        right.className = 'font-normal text-amber-600 dark:text-amber-400 text-[10px]';
                        right.textContent = timeHuman || 'Baru saja';

                        header.appendChild(left);
                        header.appendChild(right);

                        const body = document.createElement('p');
                        body.className = 'text-xs text-amber-900 dark:text-amber-200 leading-relaxed';
                        appendMessage(body, msg);

                        card.appendChild(header);
                        card.appendChild(body);
                        return card;
                    }

                    if (msg.sender_type === 'ai_luna') {
                        const row = document.createElement('div');
                        row.className = 'flex items-start gap-3 max-w-[88%]';

                        const avatar = document.createElement('div');
                        avatar.className =
                            'w-9 h-9 rounded-2xl bg-telkom-50 dark:bg-telkom-950/60 text-telkom-600 dark:text-telkom-400 flex items-center justify-center shrink-0 border border-telkom-200 dark:border-telkom-900 shadow-sm mt-0.5';
                        avatar.appendChild(makeIcon('bot', 'w-5 h-5'));

                        const bubble = document.createElement('div');
                        bubble.className =
                            'bg-gray-50 dark:bg-gray-800/80 p-4 rounded-3xl rounded-tl-sm border border-gray-200 dark:border-gray-700/60 text-sm text-gray-800 dark:text-gray-200 leading-relaxed shadow-sm';

                        const meta = document.createElement('div');
                        meta.className = 'flex items-center gap-2 mb-1';
                        const nameEl = document.createElement('span');
                        nameEl.className = 'font-bold text-xs text-telkom-600 dark:text-telkom-400';
                        nameEl.textContent = 'Luna AI';
                        const badgeEl = document.createElement('span');
                        badgeEl.className =
                            'text-[9px] px-1.5 py-0.5 rounded bg-telkom-100 dark:bg-telkom-900 text-telkom-700 dark:text-telkom-300 font-semibold';
                        badgeEl.textContent = 'Asisten Virtual';
                        const timeEl = document.createElement('span');
                        timeEl.className = 'text-[10px] text-gray-400 ml-auto';
                        timeEl.textContent = timeHuman;

                        meta.appendChild(nameEl);
                        meta.appendChild(badgeEl);
                        meta.appendChild(timeEl);

                        const body = document.createElement('div');
                        body.className = 'text-xs space-y-1';
                        appendMessage(body, msg);

                        bubble.appendChild(meta);
                        bubble.appendChild(body);
                        row.appendChild(avatar);
                        row.appendChild(bubble);
                        return row;
                    }

                    if (msg.sender_type === 'staff') {
                        const row = document.createElement('div');
                        row.className = 'flex items-start gap-3 max-w-[88%]';

                        const avatar = document.createElement('div');
                        avatar.className =
                            'w-9 h-9 rounded-2xl bg-purple-50 dark:bg-purple-950/60 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0 border border-purple-200 dark:border-purple-900 shadow-sm mt-0.5';
                        avatar.appendChild(makeIcon('user-check', 'w-5 h-5'));

                        const bubble = document.createElement('div');
                        bubble.className =
                            'bg-purple-50/50 dark:bg-purple-950/20 p-4 rounded-3xl rounded-tl-sm border border-purple-200 dark:border-purple-900 text-sm text-gray-800 dark:text-gray-200 leading-relaxed shadow-sm';

                        const meta = document.createElement('div');
                        meta.className = 'flex items-center gap-2 mb-1';
                        const nameEl = document.createElement('span');
                        nameEl.className = 'font-bold text-xs text-purple-700 dark:text-purple-300';
                        nameEl.textContent = msg.sender_name || 'Teknisi PuTI';
                        const badgeEl = document.createElement('span');
                        badgeEl.className =
                            'text-[9px] px-1.5 py-0.5 rounded bg-purple-100 dark:bg-purple-900 text-purple-700 dark:text-purple-300 font-semibold';
                        badgeEl.textContent = 'Teknisi PuTI';
                        const timeEl = document.createElement('span');
                        timeEl.className = 'text-[10px] text-gray-400 ml-auto';
                        timeEl.textContent = timeHuman;

                        meta.appendChild(nameEl);
                        meta.appendChild(badgeEl);
                        meta.appendChild(timeEl);

                        const body = document.createElement('p');
                        body.className = 'text-xs text-gray-700 dark:text-gray-300 leading-relaxed';
                        appendMessage(body, msg);

                        bubble.appendChild(meta);
                        bubble.appendChild(body);

                        if (isSafeUrl(msg.attachment_url)) {
                            bubble.appendChild(buildAttachmentBlock(
                                msg.attachment_url,
                                'border-purple-100 dark:border-purple-900/60',
                                'inline-flex items-center gap-1.5 text-xs text-purple-600 dark:text-purple-400 hover:underline',
                                'Lihat Lampiran'
                            ));
                        }

                        row.appendChild(avatar);
                        row.appendChild(bubble);
                        return row;
                    }

                    const row = document.createElement('div');
                    row.className = 'flex items-start justify-end gap-3 max-w-[88%] ml-auto';

                    const bubble = document.createElement('div');
                    bubble.className =
                        'bg-telkom-600 text-white p-4 rounded-3xl rounded-tr-sm text-sm leading-relaxed shadow-md';

                    const meta = document.createElement('div');
                    meta.className = 'flex items-center justify-between gap-4 mb-1 text-telkom-100 text-[10px]';
                    const nameEl = document.createElement('span');
                    nameEl.className = 'font-bold';
                    nameEl.textContent = msg.sender_name || 'Pelapor';
                    const timeEl = document.createElement('span');
                    timeEl.textContent = timeHuman;
                    meta.appendChild(nameEl);
                    meta.appendChild(timeEl);

                    const body = document.createElement('p');
                    body.className = 'text-xs text-white leading-relaxed';
                    appendMessage(body, msg);

                    bubble.appendChild(meta);
                    bubble.appendChild(body);

                    if (isSafeUrl(msg.attachment_url)) {
                        bubble.appendChild(buildAttachmentBlock(
                            msg.attachment_url,
                            'border-telkom-500',
                            'inline-flex items-center gap-1.5 text-xs text-telkom-100 hover:text-white underline',
                            'Unduh Lampiran'
                        ));
                    }

                    const avatar = document.createElement('div');
                    avatar.className =
                        'w-9 h-9 rounded-2xl bg-gray-100 dark:bg-gray-800 flex items-center justify-center text-gray-600 dark:text-gray-300 shrink-0 mt-0.5';
                    avatar.appendChild(makeIcon('user', 'w-5 h-5'));

                    row.appendChild(bubble);
                    row.appendChild(avatar);
                    return row;
                }

                window.SimassRealtime.subscribeTicket(ticketId, {
                    isStaff,
                    onMessage(msg) {
                        if (!msg || !threadContainer) return;
                        if (msg.id && renderedMessageIds.has(msg.id)) return;
                        if (msg.id) renderedMessageIds.add(msg.id);

                        const node = buildMessageElement(msg);
                        if (!node) return;

                        threadContainer.appendChild(node);
                        currentMessageCount += 1;
                        if (countEl) {
                            countEl.textContent = `${currentMessageCount} aktivitas`;
                        }
                        if (window.createIcons) window.createIcons();
                        node.scrollIntoView({
                            behavior: 'smooth',
                            block: 'nearest'
                        });
                    },
                    onStatusUpdated(e) {
                        if (!e) return;
                        if (statusBadge && e.status) {
                            const style = badgeStyles[e.status.color] || badgeStyles.gray;
                            statusBadge.className =
                                `inline-flex items-center px-2.5 py-1 rounded-full font-bold border ${style}`;
                            statusBadge.textContent = e.status.label || e.status.value || '';
                        }
                        if (assigneeNameEl) {
                            assigneeNameEl.textContent = e.assignee_name || 'Belum Ditugaskan';
                        }
                        if (teamRowEl && teamMembersEl && Array.isArray(e.team_members)) {
                            const names = e.team_members.map(m => m?.name).filter(Boolean);
                            teamMembersEl.textContent = names.join(', ');
                            teamRowEl.classList.toggle('hidden', names.length === 0);
                        }
                        if (typeof window.showToast === 'function' && e.status?.label) {
                            window.showToast(`Status tiket diperbarui menjadi ${e.status.label}`, 'info', 4000);
                        }
                    },
                });

                const currentUserId = @js(auth()->id());
                const currentUserName = @js(auth()->user()?->name ?? 'Pengguna');
                const presenceBar = document.getElementById('ticketPresenceBar');
                const presenceChips = document.getElementById('ticketPresenceChips');
                const collisionWarning = document.getElementById('ticketStaffCollisionWarning');
                const typingIndicator = document.getElementById('ticketTypingIndicator');
                const typingText = document.getElementById('ticketTypingText');
                let typingHideTimer = null;

                const presenceHandle = window.SimassRealtime.joinTicketPresence(ticketId, {
                    onMembersChanged(members) {
                        if (!presenceBar || !presenceChips) return;
                        const others = (members || []).filter((m) => String(m.id) !== String(currentUserId));
                        presenceChips.replaceChildren();

                        if (others.length === 0) {
                            presenceBar.classList.add('hidden');
                            if (collisionWarning) collisionWarning.classList.add('hidden');
                            return;
                        }

                        presenceBar.classList.remove('hidden');
                        let otherStaffPresent = false;

                        others.forEach((member) => {
                            if (member.is_staff) otherStaffPresent = true;
                            const chip = document.createElement('span');
                            chip.className = member.is_staff ?
                                'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-purple-100 dark:bg-purple-950/60 text-purple-700 dark:text-purple-300 border border-purple-200 dark:border-purple-800' :
                                'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-blue-100 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800';
                            chip.textContent = member.is_staff ? `${member.name} (Staf)` :
                                `${member.name} (Pelapor)`;
                            presenceChips.appendChild(chip);
                        });

                        if (collisionWarning) {
                            collisionWarning.classList.toggle('hidden', !(isStaff && otherStaffPresent));
                            if (isStaff && otherStaffPresent && window.createIcons) {
                                window.createIcons();
                            }
                        }
                    },
                    onTyping(payload) {
                        if (!typingIndicator || !typingText || !payload?.name) return;
                        typingText.textContent = `${payload.name} sedang mengetik...`;
                        typingIndicator.classList.remove('hidden');
                        clearTimeout(typingHideTimer);
                        typingHideTimer = setTimeout(() => {
                            typingIndicator.classList.add('hidden');
                        }, 3000);
                    },
                });

                const replyInput = document.getElementById('message');
                const internalCheckbox = document.querySelector('input[name="is_internal"]');
                if (replyInput) {
                    replyInput.addEventListener('input', () => {
                        // Never leak typing indicator to public presence channel when composing a private internal note
                        if (internalCheckbox && internalCheckbox.checked) return;
                        if (replyInput.value.trim().length > 0) {
                            presenceHandle.sendTyping(currentUserName);
                        }
                    });
                }
            });
        </script>
    @endpush

@endsection
