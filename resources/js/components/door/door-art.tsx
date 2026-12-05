import art from './door-art.svg?raw';

/**
 * The other half of the door, from 1024px: an abstract composition in Hackly's colours, its motto and what it is.
 */
export function DoorArt() {
    return (
        <aside className="door-art" aria-hidden="true">
            <div className="door-figure" dangerouslySetInnerHTML={{ __html: art }} />
            <div className="door-copy">
                <p className="door-eyebrow">Security scanning</p>
                <h2 className="door-motto">
                    Scan it. <span>Fix what matters.</span>
                </h2>
                <p className="door-caption">Domains and repositories you own, scanned and triaged in one calm place.</p>
            </div>
        </aside>
    );
}
