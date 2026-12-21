import { useLayoutEffect, useRef, useState, type InputHTMLAttributes } from 'react';
import { parseRupiahInput, rupiahDigits } from '../Support/DisplayFormat';

type Props = Omit<InputHTMLAttributes<HTMLInputElement>, 'value' | 'defaultValue' | 'onChange' | 'type' | 'inputMode' | 'maxLength'> & {
    value: string;
    onValueChange: (value: string) => void;
    maxDigits?: number;
};

export default function NusaRupiahInput({ value, onValueChange, maxDigits = 12, ...props }: Props) {
    const input = useRef<HTMLInputElement>(null);
    const selection = useRef<number | null>(null);
    const [invalid, setInvalid] = useState<{ value: string; message: string } | null>(null);
    const errorId = props.id ? `${props.id}-format-error` : undefined;
    useLayoutEffect(() => {
        if (value) { setInvalid(null); input.current?.setCustomValidity(''); }
        if (selection.current !== null && input.current === document.activeElement) input.current?.setSelectionRange(selection.current, selection.current);
        selection.current = null;
    }, [value]);
    return <><input {...props} ref={input} type="text" inputMode="numeric" value={invalid?.value ?? rupiahDigits(value)} aria-invalid={invalid ? true : props['aria-invalid']} aria-describedby={[props['aria-describedby'], invalid ? errorId : null].filter(Boolean).join(' ') || undefined} onChange={event => {
        const element = event.currentTarget;
        const digits = parseRupiahInput(element.value);
        if (digits === null || digits.length > maxDigits) {
            const message = digits === null ? 'Gunakan rupiah bulat tanpa pecahan atau huruf.' : `Nominal maksimal ${maxDigits} digit.`;
            selection.current = null;
            setInvalid({ value: element.value, message });
            element.setCustomValidity(message);
            onValueChange('');
            return;
        }
        setInvalid(null);
        element.setCustomValidity('');
        const before = element.value.slice(0, element.selectionStart ?? element.value.length).replace(/\D/g, '').length;
        const formatted = rupiahDigits(digits);
        let position = 0, seen = 0;
        while (position < formatted.length && seen < before) if (/\d/.test(formatted[position++])) seen++;
        selection.current = position;
        onValueChange(digits);
    }} />{invalid && <p id={errorId} className="field-error" role="alert">{invalid.message}</p>}</>;
}
