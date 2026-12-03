import { Plus, X } from 'lucide-react';
import { useState } from 'react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

/**
 * A short list of values (URLs, ports): type one, press Enter or Add.
 */
export function ListInput({ value, onChange, placeholder, inputMode, id, errors = [] }: { value: string[]; onChange: (value: string[]) => void; placeholder?: string; inputMode?: 'text' | 'numeric' | 'url'; id?: string; errors?: (string | undefined)[] }) {
    const [draft, setDraft] = useState('');

    const add = () => {
        const parts = draft
            .split(/[\s,]+/)
            .map((part) => part.trim())
            .filter(Boolean)
            .filter((part) => !value.includes(part));

        if (parts.length > 0) {
            onChange([...value, ...parts]);
        }

        setDraft('');
    };

    return (
        <div className="grid gap-2">
            <div className="flex gap-2">
                <Input
                    id={id}
                    value={draft}
                    inputMode={inputMode}
                    placeholder={placeholder}
                    onChange={(event) => setDraft(event.target.value)}
                    onKeyDown={(event) => {
                        if (event.key === 'Enter') {
                            event.preventDefault();
                            add();
                        }
                    }}
                    onBlur={() => draft.trim() && add()}
                />
                <Button type="button" variant="outline" size="icon" onClick={add} aria-label="Add">
                    <Plus />
                </Button>
            </div>
            {value.length > 0 && (
                <div className="flex flex-wrap gap-1.5">
                    {value.map((item, index) => (
                        <Badge key={item} variant={errors[index] ? 'high' : 'secondary'} className="max-w-full gap-1 font-mono font-normal" title={errors[index]}>
                            <span className="truncate">{item}</span>
                            <button type="button" className="rounded-sm opacity-60 hover:opacity-100" onClick={() => onChange(value.filter((v) => v !== item))} aria-label={`Remove ${item}`}>
                                <X className="size-3" />
                            </button>
                        </Badge>
                    ))}
                </div>
            )}
        </div>
    );
}
