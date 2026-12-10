import { render, screen } from '@testing-library/react';
import type { AnchorHTMLAttributes, PropsWithChildren } from 'react';
import { describe, expect, it, vi } from 'vitest';

import StudentShow from '@/pages/students/show';

type MockLinkProps = AnchorHTMLAttributes<HTMLAnchorElement> & {
    href: string;
};

vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    Link: ({ children, href }: MockLinkProps) => <a href={href}>{children}</a>,
    router: {
        patch: vi.fn(),
        delete: vi.fn(),
    },
}));

vi.mock('@/layouts/app-layout', () => ({
    default: ({ children }: PropsWithChildren) => <div data-testid="app-layout">{children}</div>,
}));

const sampleStudent = {
    id: 1,
    student_number: 'SS-0001',
    nisn: '0012345678',
    full_name: 'Kayla Putri',
    gender: 'female' as const,
    date_of_birth: '12-05-2017',
    status: 'active' as const,
    notes: null,
    photo_path: null,
    initials: 'KP',
    class: {
        id: 1,
        name: '3A',
        grade_level: 3,
        academic_year: '2026/2027',
        homeroom_teacher: 'Ibu Dian Puspita',
    },
};

describe('StudentShow', () => {
    it('shows archive button when can_archive is true', () => {
        render(<StudentShow student={sampleStudent} permissions={{ can_archive: true }} />);

        expect(screen.getByRole('button', { name: 'Arsipkan' })).toBeInTheDocument();
    });

    it('hides archive button when can_archive is false', () => {
        render(<StudentShow student={sampleStudent} permissions={{ can_archive: false }} />);

        expect(screen.queryByRole('button', { name: 'Arsipkan' })).not.toBeInTheDocument();
    });
});
