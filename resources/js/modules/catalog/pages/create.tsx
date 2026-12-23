import { BookForm } from '../components/book-form';
import type { Option, Suggestions } from '../types';

type Props = {
    materialTypes: Option[];
    suggestions: Suggestions;
};

const CatalogCreate = (props: Props) => <BookForm {...props} />;

export default CatalogCreate;
