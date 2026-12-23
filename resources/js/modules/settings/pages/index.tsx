import { AuthenticatedLayout } from '@/core/layouts/authenticated-layout';
import { CatalogueCard } from '../components/catalogue-card';
import type { CatalogueCard as Catalogue } from '../types';

/**
 * The way in to every settings area. Each card is one `catalogue` sent by
 * `SettingsController`; add a card there and a page under `pages/` to grow it.
 */
const SettingsIndex = ({ catalogues }: { catalogues: Catalogue[] }) => (
    <AuthenticatedLayout head="Settings" breadcrumbs={[{ title: 'Settings' }]}>
        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            {catalogues.map((catalogue) => (
                <CatalogueCard key={catalogue.key} catalogue={catalogue} />
            ))}
        </div>
    </AuthenticatedLayout>
);

export default SettingsIndex;
