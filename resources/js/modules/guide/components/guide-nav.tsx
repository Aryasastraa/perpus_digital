import { GROUP_TITLES } from '@/core/guide/constants';
import type { GuideSection } from '../hooks/use-guide-topics';

type Props = {
    sections: GuideSection[];
    selected: string;
    onSelect: (key: string) => void;
};

const Item = ({
    label,
    active,
    onClick,
}: {
    label: string;
    active: boolean;
    onClick: () => void;
}) => (
    <button
        type="button"
        onClick={onClick}
        className={`w-full rounded-md px-3 py-1.5 text-left text-sm transition-colors ${
            active
                ? 'bg-brand-secondary font-medium text-white'
                : 'text-slate-700 hover:bg-slate-100'
        }`}
    >
        {label}
    </button>
);

export const GuideNav = ({ sections, selected, onSelect }: Props) => (
    <nav className="space-y-4" data-tour="guide-nav">
        <div>
            <p className="mb-1 px-3 text-xs font-semibold tracking-wide text-slate-400 uppercase">
                Akun
            </p>
            <Item
                label="Login & Logout"
                active={selected === 'account'}
                onClick={() => onSelect('account')}
            />
        </div>

        {sections.map((section) => (
            <div key={section.group}>
                <p className="mb-1 px-3 text-xs font-semibold tracking-wide text-slate-400 uppercase">
                    {GROUP_TITLES[section.group] ?? section.group}
                </p>
                <div className="space-y-0.5">
                    {section.topics.map(({ guide }) => (
                        <Item
                            key={guide.key}
                            label={guide.title}
                            active={selected === guide.key}
                            onClick={() => onSelect(guide.key)}
                        />
                    ))}
                </div>
            </div>
        ))}
    </nav>
);
