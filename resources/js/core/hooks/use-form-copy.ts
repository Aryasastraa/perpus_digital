import { createContext, useContext } from 'react';
import { FORM_COPY } from '@/core/lib/form-copy';
import type { FormLocale } from '@/core/lib/form-copy';

export const FormLocaleContext = createContext<FormLocale>('en');

export const useFormCopy = () => FORM_COPY[useContext(FormLocaleContext)];
