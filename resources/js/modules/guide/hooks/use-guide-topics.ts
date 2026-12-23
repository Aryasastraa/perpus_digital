import { useMemo } from 'react';
import { GUIDE_SECTIONS } from '@/core/guide/constants';
import { PAGE_GUIDES } from '@/core/guide/tours/pages';
import { TASKS } from '@/core/guide/tours/tasks';
import type { GuideTask, PageGuide } from '@/core/guide/types';
import { useAccess } from '@/core/hooks/use-access';

export type GuideTopic = { guide: PageGuide; tasks: GuideTask[] };

export type GuideSection = { group: string; topics: GuideTopic[] };

/** Dashboard needs no permission to open, so its guide needs none to read. */
const OPEN_TO_ALL = ['dashboard'];

/**
 * The guides this reader may see, each narrowed to the tasks they hold the
 * permission for — `user.view` alone shows how to find an account, not how
 * to delete one.
 */
export function useGuideTopics(): GuideSection[] {
    const { permissions, modules } = useAccess();

    return useMemo(() => {
        const holds = (permission?: string | string[]) =>
            permission === undefined ||
            [permission].flat().some((p) => permissions.includes(p));

        return GUIDE_SECTIONS.map(({ group, keys }) => ({
            group,
            topics: keys.flatMap((key) => {
                const guide = PAGE_GUIDES.find((g) => g.key === key);

                if (
                    !guide ||
                    (!OPEN_TO_ALL.includes(key) && !modules.includes(key))
                ) {
                    return [];
                }

                return [
                    {
                        guide,
                        tasks: (TASKS[key] ?? []).filter((task) =>
                            holds(task.permission),
                        ),
                    },
                ];
            }),
        })).filter((section) => section.topics.length > 0);
    }, [permissions, modules]);
}
