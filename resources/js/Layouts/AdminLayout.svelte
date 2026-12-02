<script>
import { Link, router, usePage } from '@inertiajs/svelte';
import UploadProgressModal from '../Components/UploadProgressModal.svelte';
import {
    uploadState,
    pauseUpload,
    resumeUpload,
    toggleMinimizeUpload,
    cancelUpload,
    retryUpload,
    refreshPage,
    closeUploadModal,
} from '../stores/uploadManager.svelte.js';

let { title = 'แผงควบคุมผู้ดูแลระบบ', children } = $props();

const page = usePage();
let user = $derived(page.props.auth?.user);
let flash = $derived(page.props.flash ?? {});
let visibleFlash = $state({ success: null, error: null, status: null });

$effect(() => {
    const success = flash.success ?? null;
    const error = flash.error ?? null;
    const status = flash.status ?? null;

    visibleFlash = { success, error, status };

    if (!success && !error && !status) {
        return;
    }

    const timer = setTimeout(() => {
        visibleFlash = { success: null, error: null, status: null };
    }, 3000);

    return () => clearTimeout(timer);
});
let notifications = $derived(page.props.notifications ?? { unread_count: 0, items: [] });
let currentUrl = $derived(page.url ?? '/');

let showNotifDropdown = $state(false);
let mobileNavOpen = $state(false);

$effect(() => {
    currentUrl;
    mobileNavOpen = false;
    showNotifDropdown = false;
});

function userInitial(name) {
    if (!name) {
        return 'A';
    }
    return name.trim().charAt(0).toUpperCase();
}

function formatNotifTime(iso) {
    if (!iso) {
        return '';
    }
    const date = new Date(iso);
    const diffSec = Math.floor((Date.now() - date.getTime()) / 1000);
    if (diffSec < 60) {
        return 'เมื่อสักครู่';
    }
    if (diffSec < 3600) {
        return `${Math.floor(diffSec / 60)} นาทีที่แล้ว`;
    }
    if (diffSec < 86400) {
        return `${Math.floor(diffSec / 3600)} ชม. ที่แล้ว`;
    }
    return date.toLocaleDateString('th-TH', { day: 'numeric', month: 'short' });
}

function resolveNotificationUrl(n) {
    if (n?.url) {
        return n.url;
    }
    if (n?.data?.url) {
        return n.data.url;
    }
    if (n?.type === 'file_shared') {
        return '/shares?tab=with_me';
    }
    if (['access_requested', 'access_request_reminder', 'access_request_escalated'].includes(n?.type)) {
        return '/access-requests?tab=incoming';
    }
    if (['access_approved', 'access_denied'].includes(n?.type)) {
        return '/access-requests?tab=mine';
    }
    return '/files';
}

function markAllRead() {
    router.post('/notifications/read-all', {}, {
        preserveScroll: true,
    });
}

function openNotification(n) {
    showNotifDropdown = false;
    const targetUrl = resolveNotificationUrl(n);

    if (!n.read_at) {
        router.patch(`/notifications/${n.id}/read`, { redirect: true });
        return;
    }

    router.visit(targetUrl);
}

function handleWindowKeydown(e) {
    if (e.key === 'Escape') {
        showNotifDropdown = false;
        mobileNavOpen = false;
    }
}
</script>

<svelte:window onkeydown={handleWindowKeydown} />

<div class="min-h-[100dvh] bg-gradient-to-br from-slate-100 via-slate-50 to-indigo-50/40 text-slate-900 font-sans flex flex-col lg:flex-row antialiased">
    <!-- Mobile & Tablet Drawer Backdrop -->
    {#if mobileNavOpen}
        <button
            type="button"
            onclick={() => (mobileNavOpen = false)}
            aria-label="ปิดเมนูผู้ดูแล"
            class="fixed inset-0 z-40 bg-slate-950/55 backdrop-blur-xs lg:hidden cursor-pointer"
        ></button>
    {/if}

    <!-- Midnight Indigo Sidebar (Persistent on Desktop lg+, Slide-over Drawer on Mobile & Tablet) -->
    <aside
        class="fixed inset-y-0 left-0 z-50 w-72 max-w-[82vw] lg:static lg:w-68 lg:max-w-none bg-gradient-to-b from-[#0F172A] via-[#111827] to-[#0B1120] text-slate-200 flex flex-col shrink-0 border-r border-indigo-950/60 shadow-2xl shadow-indigo-950/20 transform transition-transform duration-200 ease-out {mobileNavOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'}"
    >
        <!-- Brand Header -->
        <div class="p-4 border-b border-slate-800/80 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-500 via-violet-500 to-purple-600 text-white flex items-center justify-center font-bold text-sm shadow-lg shadow-indigo-500/30 shrink-0">
                    <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="2" width="20" height="8" rx="2" ry="2" />
                        <rect x="2" y="14" width="20" height="8" rx="2" ry="2" />
                        <line x1="6" y1="6" x2="6.01" y2="6" />
                        <line x1="6" y1="18" x2="6.01" y2="18" />
                    </svg>
                </div>
                <div>
                    <div class="font-bold text-sm text-white tracking-tight">
                        NAS Admin
                    </div>
                    <div class="text-[11px] text-slate-400">ศูนย์ควบคุมผู้ดูแลระบบ</div>
                </div>
            </div>

            <button
                type="button"
                onclick={() => (mobileNavOpen = false)}
                class="lg:hidden p-2 rounded-lg border border-slate-700 text-slate-300 hover:text-white hover:bg-slate-800 transition cursor-pointer"
                aria-label="ปิดเมนูผู้ดูแล"
            >
                <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </div>

        <!-- Navigation Links -->
        <nav class="flex p-3 flex-1 flex-col gap-1.5 text-xs overflow-y-auto">
            <div class="px-3 pt-2 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                การจัดการระบบ
            </div>

            <Link
                href="/admin/dashboard"
                onclick={() => (mobileNavOpen = false)}
                class="px-3 py-2.5 rounded-xl flex items-center gap-3 transition-all duration-200 {currentUrl.startsWith('/admin/dashboard') ? 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white font-semibold shadow-md shadow-indigo-600/30' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white'}"
            >
                <span class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 {currentUrl.startsWith('/admin/dashboard') ? 'bg-white/15 text-white' : 'bg-slate-800/80 text-indigo-400'}">
                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="7" height="9" x="3" y="3" rx="1" />
                        <rect width="7" height="5" x="14" y="3" rx="1" />
                        <rect width="7" height="9" x="14" y="12" rx="1" />
                        <rect width="7" height="5" x="3" y="16" rx="1" />
                    </svg>
                </span>
                <span>แดชบอร์ด & ฮาร์ดแวร์ดิสก์</span>
            </Link>

            <Link
                href="/admin/users"
                onclick={() => (mobileNavOpen = false)}
                class="px-3 py-2.5 rounded-xl flex items-center gap-3 transition-all duration-200 {currentUrl.startsWith('/admin/users') ? 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white font-semibold shadow-md shadow-indigo-600/30' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white'}"
            >
                <span class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 {currentUrl.startsWith('/admin/users') ? 'bg-white/15 text-white' : 'bg-slate-800/80 text-indigo-400'}">
                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                        <circle cx="9" cy="7" r="4" />
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                        <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                    </svg>
                </span>
                <span>ผู้ใช้งานและแผนก</span>
            </Link>

            <Link
                href="/admin/audit-logs"
                onclick={() => (mobileNavOpen = false)}
                class="px-3 py-2.5 rounded-xl flex items-center gap-3 transition-all duration-200 {currentUrl.startsWith('/admin/audit-logs') ? 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white font-semibold shadow-md shadow-indigo-600/30' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white'}"
            >
                <span class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 {currentUrl.startsWith('/admin/audit-logs') ? 'bg-white/15 text-white' : 'bg-slate-800/80 text-indigo-400'}">
                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10" />
                        <path d="m9 12 2 2 4-4" />
                    </svg>
                </span>
                <span>ประวัติความปลอดภัย</span>
            </Link>

            <div class="px-3 pt-4 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                พื้นที่ผู้ใช้งาน
            </div>

            <Link
                href="/files"
                onclick={() => (mobileNavOpen = false)}
                class="px-3 py-2.5 rounded-xl flex items-center justify-between gap-3 text-slate-300 bg-slate-800/40 border border-slate-700/50 hover:bg-slate-800 hover:border-amber-400/40 hover:text-white transition-all duration-200"
            >
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-lg bg-amber-500/15 text-amber-400 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z" />
                        </svg>
                    </span>
                    <span class="font-medium">ไปยังคลังไฟล์</span>
                </div>
                <span class="text-slate-500">&rarr;</span>
            </Link>
        </nav>

        <!-- System Quick Status Card in Sidebar -->
        <div class="p-3.5 m-3 rounded-xl bg-slate-800/50 border border-slate-700/60 text-xs flex flex-col gap-1.5 shrink-0">
            <div class="flex items-center justify-between text-[11px] text-slate-300">
                <span class="font-medium">เซิร์ฟเวอร์หลัก</span>
                <span class="flex items-center gap-1.5 text-emerald-400 font-semibold">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    ออนไลน์ปกติ
                </span>
            </div>
            <div class="text-[10px] text-slate-400 font-mono">
                Linux RAID · mdadm subsystem
            </div>
        </div>
    </aside>

    <!-- Main Content Container -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Frosted Glass Topbar -->
        <header class="sticky top-0 z-30 h-14 sm:h-16 bg-white/85 backdrop-blur-md border-b border-slate-200/80 px-3 sm:px-5 lg:px-6 flex items-center justify-between gap-2 shadow-[0_1px_10px_rgba(15,23,42,0.03)]">
            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                <!-- Mobile & Tablet Hamburger Button -->
                <button
                    type="button"
                    onclick={() => (mobileNavOpen = !mobileNavOpen)}
                    class="lg:hidden p-2 rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-100 hover:text-slate-900 transition cursor-pointer shrink-0"
                    aria-label="เปิดเมนูผู้ดูแล"
                >
                    <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="3" y1="12" x2="21" y2="12" />
                        <line x1="3" y1="6" x2="21" y2="6" />
                        <line x1="3" y1="18" x2="21" y2="18" />
                    </svg>
                </button>

                <h1 class="text-sm sm:text-base font-bold text-slate-900 tracking-tight truncate">{title}</h1>
                <div class="hidden xl:flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200/80 text-[11px] text-emerald-700 font-semibold shrink-0">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>ระบบฮาร์ดแวร์เสถียร</span>
                </div>
            </div>

            {#if user}
                <div class="flex items-center gap-1.5 sm:gap-3 shrink-0">
                    <!-- Notifications -->
                    <div class="relative">
                        <button
                            type="button"
                            onclick={() => (showNotifDropdown = !showNotifDropdown)}
                            class="relative p-2 sm:p-2.5 rounded-xl text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition cursor-pointer"
                            title="การแจ้งเตือน"
                            aria-label="การแจ้งเตือน"
                            aria-expanded={showNotifDropdown}
                        >
                            <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9" />
                                <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" />
                            </svg>
                            {#if notifications.unread_count > 0}
                                <span class="absolute top-0.5 right-0.5 sm:top-1 sm:right-1 min-w-[18px] h-[18px] px-1 flex items-center justify-center bg-rose-600 text-white text-[10px] font-bold rounded-full shadow-xs">
                                    {notifications.unread_count > 99 ? '99+' : notifications.unread_count}
                                </span>
                            {/if}
                        </button>

                        {#if showNotifDropdown}
                            <button
                                type="button"
                                onclick={() => (showNotifDropdown = false)}
                                aria-label="ปิดการแจ้งเตือน"
                                class="fixed inset-0 z-40 cursor-default bg-transparent"
                            ></button>

                            <div class="fixed left-3 right-3 top-16 sm:absolute sm:left-auto sm:right-0 sm:top-auto sm:mt-2 sm:w-80 md:w-96 bg-white rounded-2xl shadow-xl border border-slate-200/90 z-50 overflow-hidden animate-fade-up">
                                <div class="p-3.5 border-b border-slate-100 bg-slate-50/80 flex items-center justify-between">
                                    <span class="text-xs font-bold text-slate-900">การแจ้งเตือน</span>
                                    {#if notifications.unread_count > 0}
                                        <button
                                            type="button"
                                            onclick={markAllRead}
                                            class="text-xs text-indigo-600 hover:underline cursor-pointer font-medium"
                                        >
                                            อ่านทั้งหมด
                                        </button>
                                    {/if}
                                </div>
                                <div class="max-h-[65dvh] sm:max-h-80 overflow-y-auto divide-y divide-slate-100 text-xs">
                                    {#if (notifications.items ?? []).length === 0}
                                        <div class="p-6 text-center text-slate-400">
                                            ไม่มีการแจ้งเตือน
                                        </div>
                                    {:else}
                                        {#each notifications.items as n (n.id)}
                                            <button
                                                type="button"
                                                onclick={() => openNotification(n)}
                                                class="w-full text-left p-3.5 hover:bg-indigo-50/60 active:bg-indigo-50 transition flex items-start gap-2.5 cursor-pointer group {!n.read_at ? 'bg-indigo-50/50' : ''}"
                                            >
                                                <span class="mt-1.5 w-2 h-2 rounded-full shrink-0 {!n.read_at ? 'bg-indigo-600' : 'bg-slate-200'}"></span>
                                                <div class="flex-1 min-w-0 flex flex-col gap-1">
                                                    <div class="font-medium text-slate-800 leading-snug group-hover:text-indigo-700 transition-colors">
                                                        {n.data?.message ?? n.type}
                                                    </div>
                                                    <div class="flex items-center justify-between gap-2 text-[11px] text-slate-500">
                                                        <span>
                                                            {#if n.data?.permission}
                                                                สิทธิ์: {n.data.permission === 'edit' ? 'ดูและแก้ไข' : 'ดูอย่างเดียว'}
                                                            {:else}
                                                                คลิกเพื่อเปิดดู
                                                            {/if}
                                                        </span>
                                                        {#if n.created_at}
                                                            <span class="text-[10px] text-slate-400 shrink-0">{formatNotifTime(n.created_at)}</span>
                                                        {/if}
                                                    </div>
                                                </div>
                                                <svg class="w-4 h-4 mt-1 text-slate-300 group-hover:text-indigo-600 group-hover:translate-x-0.5 transition shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="m9 18 6-6-6-6" />
                                                </svg>
                                            </button>
                                        {/each}
                                    {/if}
                                </div>
                            </div>
                        {/if}
                    </div>

                    <!-- Admin Profile & Avatar -->
                    <Link
                        href="/settings/profile"
                        class="flex items-center gap-2 sm:gap-2.5 pl-1.5 sm:pl-2 border-l border-slate-200 hover:opacity-85 transition"
                        title="แก้ไขโปรไฟล์"
                    >
                        {#if user.avatar_url}
                            <img
                                src={user.avatar_url}
                                alt={user.name}
                                class="w-8 h-8 sm:w-9 sm:h-9 rounded-full object-cover border border-slate-200 shadow-xs shrink-0"
                            />
                        {:else}
                            <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-gradient-to-br from-indigo-600 to-violet-600 text-white font-bold text-xs flex items-center justify-center shadow-xs shrink-0">
                                {userInitial(user.name)}
                            </div>
                        {/if}
                        <div class="hidden md:block text-left">
                            <div class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                                <span class="max-w-[140px] truncate">{user.name}</span>
                                <span class="px-2 py-0.5 text-[10px] rounded-full font-semibold bg-indigo-100 text-indigo-700 shrink-0">
                                    ผู้ดูแลระบบ
                                </span>
                            </div>
                            <div class="text-[11px] text-slate-500 max-w-[200px] truncate">
                                {user.email}
                            </div>
                        </div>
                    </Link>

                    <!-- Logout Button -->
                    <Link
                        href="/logout"
                        method="post"
                        as="button"
                        title="ออกจากระบบ"
                        class="p-2 sm:px-3.5 sm:py-2 rounded-xl text-xs font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200 transition cursor-pointer shadow-2xs inline-flex items-center gap-1.5"
                    >
                        <svg class="w-4 h-4 sm:hidden" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                            <polyline points="16 17 21 12 16 7" />
                            <line x1="21" y1="12" x2="9" y2="12" />
                        </svg>
                        <span class="hidden sm:inline">ออกจากระบบ</span>
                    </Link>
                </div>
            {/if}
        </header>

        <!-- Flash Banners & Content -->
        <main class="p-3 sm:p-5 lg:p-6 flex-1 max-w-7xl w-full mx-auto animate-fade-up">
            {#if visibleFlash.success}
                <div class="mb-4 sm:mb-5 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center gap-2.5 shadow-2xs">
                    <svg class="w-4 h-4 shrink-0 text-emerald-600" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                        <polyline points="22 4 12 14.01 9 11.01" />
                    </svg>
                    <span>{visibleFlash.success}</span>
                </div>
            {/if}

            {#if visibleFlash.error}
                <div class="mb-4 sm:mb-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium flex items-center gap-2.5 shadow-2xs">
                    <svg class="w-4 h-4 shrink-0 text-rose-600" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10" />
                        <line x1="12" y1="8" x2="12" y2="12" />
                        <line x1="12" y1="16" x2="12.01" y2="16" />
                    </svg>
                    <span>{visibleFlash.error}</span>
                </div>
            {/if}

            {#if visibleFlash.status}
                <div class="mb-4 sm:mb-5 p-3.5 rounded-xl bg-sky-50 border border-sky-200 text-sky-800 text-xs font-medium flex items-center gap-2.5 shadow-2xs">
                    <svg class="w-4 h-4 shrink-0 text-sky-600" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10" />
                        <line x1="12" y1="16" x2="12" y2="12" />
                        <line x1="12" y1="8" x2="12.01" y2="8" />
                    </svg>
                    <span>{visibleFlash.status}</span>
                </div>
            {/if}

            {@render children()}
        </main>
    </div>

    <!-- Global Floating Upload Progress Panel (ทำงานต่อได้แม้เปลี่ยนหน้า) -->
    <UploadProgressModal
        open={uploadState.open}
        minimized={uploadState.minimized}
        status={uploadState.status}
        percentage={uploadState.percentage}
        loadedBytes={uploadState.loadedBytes}
        totalBytes={uploadState.totalBytes}
        speedBytesPerSec={uploadState.speedBytesPerSec}
        elapsedSeconds={uploadState.elapsedSeconds}
        remainingSeconds={uploadState.remainingSeconds}
        estimatedFinishAt={uploadState.estimatedFinishAt}
        finishedClockAt={uploadState.finishedClockAt}
        files={uploadState.files}
        destination={uploadState.destination}
        errorMessage={uploadState.errorMessage}
        quotaInfo={uploadState.quotaInfo}
        canRetry={uploadState.canRetry}
        canResume={uploadState.canResume}
        onpause={pauseUpload}
        onresume={resumeUpload}
        onminimize={toggleMinimizeUpload}
        oncancel={cancelUpload}
        onretry={retryUpload}
        onrefresh={refreshPage}
        onclose={closeUploadModal}
    />
</div>
