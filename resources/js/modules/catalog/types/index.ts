export type Option = { id: number; name: string };

export type BookRow = {
    id: number;
    title: string;
    isbn: string | null;
    edition: string | null;
    publish_year: number | null;
    publish_place: string | null;
    language: string;
    classification: string | null;
    call_number: string | null;
    collation: string | null;
    description: string | null;
    is_public: boolean;
    material_type_id: number | null;
    material_type?: string | null;
    publisher?: string | null;
    authors?: string[];
    subjects?: string[];
    items_count?: number;
    available_items_count?: number;
};

export type BookItemRow = {
    id: number;
    item_code: string;
    inventory_code: string | null;
    collection_type_id: number | null;
    collection_type: string | null;
    location_id: number | null;
    location: string | null;
    status: string;
    status_label: string;
    acquired_at: string | null;
    price: number | null;
};

/** Names already in the catalogue, offered while typing. */
export type Suggestions = {
    authors: string[];
    subjects: string[];
    publishers: string[];
};

export type StatusOption = { value: string; label: string };

export type MasterRow = { id: number; name: string; usage_count: number };
