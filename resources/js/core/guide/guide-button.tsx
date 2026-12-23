import { Link, router, usePage } from '@inertiajs/react';
import { CircleHelp } from 'lucide-react';
import { useEffect } from 'react';
import { Button } from '@/core/components/ui/button';
import { useNavigation } from '@/core/hooks/use-navigation';
import type { SharedProps } from '@/types';
import { runTour } from './lib/run-tour';
import { pageSteps } from './tours/common';
import { guideFor } from './tours/pages';
import { welcomeSteps } from './tours/welcome';

/**
 * ⚠️ Module-level, not state. The layout remounts on every Inertia visit, and
 * the welcome tour must not start a second time while the request marking it
 * seen is still in flight.
 */
let welcomeStarted = false;

const TOUR_PARAM = 'tour';

export const GuideButton = () => {
    const { props, url } = usePage<SharedProps>();
    const { auth } = props;
    const groups = useNavigation();

    const path = url.split('?')[0];
    const guide = guideFor(path);
    const firstName = auth.user?.name.split(' ')[0];

    const screen = guide?.screens?.find((s) => s.match.test(path));

    const startPage = () =>
        guide && runTour(screen ? screen.steps : pageSteps(guide));

    useEffect(() => {
        const params = new URLSearchParams(window.location.search);

        // Arriving from the guide page's "Mulai tur". The parameter is
        // dropped first so a reload does not replay the tour.
        if (params.has(TOUR_PARAM)) {
            params.delete(TOUR_PARAM);
            const query = params.toString();
            window.history.replaceState(
                window.history.state,
                '',
                `${window.location.pathname}${query ? `?${query}` : ''}`,
            );

            const timer = window.setTimeout(startPage, 300);

            return () => window.clearTimeout(timer);
        }

        if (auth.user && !auth.user.guide_seen_at && !welcomeStarted) {
            welcomeStarted = true;

            // ⚠️ Shown once only, and marked on close as well as on finish:
            // someone who dismisses it has seen it. Nothing replays it.
            const timer = window.setTimeout(
                () =>
                    runTour(welcomeSteps(groups, firstName), () =>
                        router.post(
                            '/guide/seen',
                            {},
                            { preserveScroll: true, preserveState: true },
                        ),
                    ),
                300,
            );

            return () => window.clearTimeout(timer);
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    if (!guide) {
        return (
            <Button
                variant="outline"
                size="icon"
                aria-label="Panduan"
                title="Panduan"
                data-tour="guide-button"
                asChild
            >
                <Link href="/guide">
                    <CircleHelp className="h-4 w-4" />
                </Link>
            </Button>
        );
    }

    return (
        <Button
            variant="outline"
            size="icon"
            aria-label="Tur halaman ini"
            title="Tur halaman ini"
            data-tour="guide-button"
            onClick={startPage}
        >
            <CircleHelp className="h-4 w-4" />
        </Button>
    );
};
