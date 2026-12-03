import { Check, ChevronsUpDown, X } from 'lucide-react';
import { useState } from 'react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Command, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList } from '@/components/ui/command';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { cn } from '@/lib/utils';
import type { Option } from '@/types';

export function MultiSelect({
    options,
    value,
    onChange,
    placeholder = 'Select…',
    empty = 'Nothing found.',
    className,
    id,
}: {
    options: Option[];
    value: string[];
    onChange: (value: string[]) => void;
    placeholder?: string;
    empty?: string;
    className?: string;
    id?: string;
}) {
    const [open, setOpen] = useState(false);
    const selected = options.filter((option) => value.includes(option.id));

    const toggle = (id: string) => onChange(value.includes(id) ? value.filter((v) => v !== id) : [...value, id]);

    return (
        <Popover open={open} onOpenChange={setOpen} modal>
            <PopoverTrigger asChild>
                <Button id={id} type="button" variant="outline" role="combobox" aria-expanded={open} className={cn('h-auto min-h-9 w-full justify-between px-3 py-1.5 font-normal', className)}>
                    <span className="flex flex-1 flex-wrap gap-1">
                        {selected.length === 0 ? (
                            <span className="text-muted-foreground">{placeholder}</span>
                        ) : (
                            selected.map((option) => (
                                <Badge key={option.id} variant="secondary" className="gap-1 font-normal">
                                    {option.name}
                                    <span
                                        role="button"
                                        tabIndex={-1}
                                        className="rounded-sm opacity-60 hover:opacity-100"
                                        onClick={(event) => {
                                            event.stopPropagation();
                                            toggle(option.id);
                                        }}
                                    >
                                        <X className="size-3" />
                                    </span>
                                </Badge>
                            ))
                        )}
                    </span>
                    <ChevronsUpDown className="ml-2 size-4 shrink-0 opacity-50" />
                </Button>
            </PopoverTrigger>
            <PopoverContent className="w-(--radix-popover-trigger-width) p-0" align="start">
                <Command>
                    <CommandInput placeholder="Search…" />
                    <CommandList>
                        <CommandEmpty>{empty}</CommandEmpty>
                        <CommandGroup>
                            {options.map((option) => (
                                <CommandItem key={option.id} value={option.name} onSelect={() => toggle(option.id)}>
                                    <span className={cn('flex size-4 items-center justify-center rounded-[4px] border', value.includes(option.id) ? 'border-primary bg-primary text-primary-foreground' : 'border-input')}>
                                        {value.includes(option.id) && <Check className="size-3 text-current" />}
                                    </span>
                                    <span className="truncate">{option.name}</span>
                                </CommandItem>
                            ))}
                        </CommandGroup>
                    </CommandList>
                </Command>
            </PopoverContent>
        </Popover>
    );
}

export function SearchSelect({
    options,
    value,
    onChange,
    placeholder = 'Select…',
    empty = 'Nothing found.',
    id,
    invalid,
}: {
    options: Option[];
    value: string | null;
    onChange: (value: string) => void;
    placeholder?: string;
    empty?: string;
    id?: string;
    invalid?: boolean;
}) {
    const [open, setOpen] = useState(false);
    const current = options.find((option) => option.id === value);

    return (
        <Popover open={open} onOpenChange={setOpen} modal>
            <PopoverTrigger asChild>
                <Button id={id} type="button" variant="outline" role="combobox" aria-expanded={open} aria-invalid={invalid} className="w-full justify-between font-normal">
                    <span className={cn('truncate', !current && 'text-muted-foreground')}>{current?.name ?? placeholder}</span>
                    <ChevronsUpDown className="ml-2 size-4 shrink-0 opacity-50" />
                </Button>
            </PopoverTrigger>
            <PopoverContent className="w-(--radix-popover-trigger-width) p-0" align="start">
                <Command>
                    <CommandInput placeholder="Search…" />
                    <CommandList>
                        <CommandEmpty>{empty}</CommandEmpty>
                        <CommandGroup>
                            {options.map((option) => (
                                <CommandItem
                                    key={option.id}
                                    value={option.name}
                                    onSelect={() => {
                                        onChange(option.id);
                                        setOpen(false);
                                    }}
                                >
                                    <Check className={cn('size-4', value === option.id ? 'opacity-100' : 'opacity-0')} />
                                    <span className="truncate">{option.name}</span>
                                </CommandItem>
                            ))}
                        </CommandGroup>
                    </CommandList>
                </Command>
            </PopoverContent>
        </Popover>
    );
}
