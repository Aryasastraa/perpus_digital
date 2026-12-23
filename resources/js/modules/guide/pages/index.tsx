import { useState } from 'react';
import { AuthenticatedLayout } from '@/core/layouts/authenticated-layout';
import { GuideNav } from '../components/guide-nav';
import { TaskList } from '../components/task-list';
import { TopicPanel } from '../components/topic-panel';
import { ACCOUNT_TOPICS } from '../constants';
import { useGuideTopics } from '../hooks/use-guide-topics';

const ACCOUNT = 'account';

/**
 * The selected topic lives in the URL hash, so a link such as
 * `/guide#user` can be sent to a colleague and opens on that topic.
 */
const GuideIndex = () => {
    const sections = useGuideTopics();
    const topics = sections.flatMap((section) => section.topics);

    const [selected, setSelected] = useState(() => {
        const hash = window.location.hash.slice(1);

        return topics.some((topic) => topic.guide.key === hash)
            ? hash
            : ACCOUNT;
    });

    const select = (key: string) => {
        setSelected(key);
        window.history.replaceState(window.history.state, '', `#${key}`);
        window.scrollTo({ top: 0 });
    };

    const topic = topics.find((t) => t.guide.key === selected);

    return (
        <AuthenticatedLayout head="Guide" breadcrumbs={[{ title: 'Guide' }]}>
            <div className="space-y-6">
                <div className="rounded-md border border-slate-200 bg-white p-5">
                    <h1 className="text-lg font-semibold text-brand-primary">
                        Panduan Penggunaan
                    </h1>
                    <p className="mt-1 text-sm text-slate-600">
                        Penjelasan dan langkah-langkah setiap fitur, sesuai
                        akses Anda.
                    </p>
                </div>

                <div className="grid gap-6 md:grid-cols-[220px_minmax(0,1fr)]">
                    <aside className="md:sticky md:top-4 md:self-start">
                        <GuideNav
                            sections={sections}
                            selected={selected}
                            onSelect={select}
                        />
                    </aside>

                    <div className="min-w-0" data-tour="guide-content">
                        {topic ? (
                            <TopicPanel topic={topic} />
                        ) : (
                            <div className="space-y-6">
                                <div>
                                    <h2 className="text-xl font-semibold text-brand-primary">
                                        Login & Logout
                                    </h2>
                                    <p className="mt-1 text-sm text-slate-600">
                                        Masuk ke aplikasi, mengganti password
                                        akun baru, dan keluar.
                                    </p>
                                </div>
                                <TaskList tasks={ACCOUNT_TOPICS} />
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
};

export default GuideIndex;
