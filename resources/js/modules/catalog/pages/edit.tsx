import { BookForm } from '../components/book-form';
import type { BookRow, Option, Suggestions } from '../types';

type Props = {
    book: BookRow;
    materialTypes: Option[];
    suggestions: Suggestions;
};

const CatalogEdit = (props: Props) => <BookForm {...props} />;

export default CatalogEdit;
