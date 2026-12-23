import { driver } from 'driver.js';
import 'driver.js/dist/driver.css';
import '../guide.css';
import type { GuideStep } from '../types';

/**
 * ⚠️ Steps whose element is not on screen are dropped before the tour starts —
 * absent, or hidden behind an inactive tab. The common steps (filters, table,
 * header button) are offered to every page, and driver.js would otherwise
 * point a popover at nothing in the corner.
 */
export function runTour(steps: GuideStep[], onDone?: () => void): void {
    const present = steps.filter(
        (step) =>
            !step.element ||
            document.querySelector(step.element)?.getClientRects().length,
    );

    if (present.length === 0) {
        return;
    }

    driver({
        showProgress: present.length > 1,
        progressText: '{{current}} dari {{total}}',
        nextBtnText: 'Lanjut',
        prevBtnText: 'Kembali',
        doneBtnText: 'Selesai',
        popoverClass: 'app-guide',
        stagePadding: 6,
        stageRadius: 8,
        steps: present.map((step) => ({
            element: step.element,
            popover: { title: step.title, description: step.description },
        })),
        onDestroyed: () => onDone?.(),
    }).drive();
}
