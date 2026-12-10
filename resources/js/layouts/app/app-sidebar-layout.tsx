import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';
import { CheckCircle2, CircleAlert, X } from 'lucide-react';
import { type ReactNode, useEffect, useState } from 'react';

interface AppSidebarLayoutProps {
    children: ReactNode;
    breadcrumbs?: BreadcrumbItem[];
}

export default function AppSidebarLayout({ children, breadcrumbs = [] }: AppSidebarLayoutProps) {
    const { flash } = usePage<SharedData>().props;
    const flashMessage = flash?.error
        ? { type: 'error' as const, text: flash.error }
        : flash?.success
          ? { type: 'success' as const, text: flash.success }
          : null;
    const [dismissedKey, setDismissedKey] = useState<string | null>(null);
    const currentKey = flashMessage ? `${flashMessage.type}:${flashMessage.text}` : null;

    useEffect(() => {
        if (!currentKey) {
            setDismissedKey(null);
        }
    }, [currentKey]);

    const showFlash = flashMessage !== null && currentKey !== dismissedKey;

    return (
        <AppShell variant="sidebar">
            <AppSidebar />

            <AppContent variant="sidebar">
                <div className="relative z-20 shrink-0">
                    <AppSidebarHeader breadcrumbs={breadcrumbs} />
                </div>

                <div className="dashboard-scroll min-h-0 flex-1 overflow-y-auto overscroll-contain scroll-smooth">
                    {showFlash && (
                        <div className="mx-auto w-full max-w-[1600px] px-4 pt-4 md:px-6">
                            <div
                                role={flashMessage.type === 'error' ? 'alert' : 'status'}
                                aria-live={flashMessage.type === 'error' ? 'assertive' : 'polite'}
                                className={`flex items-center gap-3 rounded-2xl border px-4 py-3 text-sm font-medium shadow-sm ${
                                    flashMessage.type === 'success'
                                        ? 'border-[#cce9e2] bg-[#effaf7] text-[#277b70]'
                                        : 'border-[#f0d0cd] bg-[#fff3f2] text-[#b84f4f]'
                                }`}
                            >
                                {flashMessage.type === 'success' ? (
                                    <CheckCircle2 className="size-5 shrink-0" aria-hidden="true" />
                                ) : (
                                    <CircleAlert className="size-5 shrink-0" aria-hidden="true" />
                                )}
                                <span className="flex-1">{flashMessage.text}</span>
                                <button
                                    type="button"
                                    aria-label="Tutup notifikasi"
                                    onClick={() => setDismissedKey(currentKey)}
                                    className="grid size-7 shrink-0 place-items-center rounded-lg transition hover:bg-black/5"
                                >
                                    <X className="size-4" aria-hidden="true" />
                                </button>
                            </div>
                        </div>
                    )}
                    {children}
                </div>
            </AppContent>
        </AppShell>
    );
}
