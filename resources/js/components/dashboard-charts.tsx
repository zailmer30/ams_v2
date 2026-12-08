import { useId, useState } from 'react';
import { formatPesoCompact, formatPesoTrim } from '@/lib/money';

type SeriesPoint = {
    month: string;
    year: number;
    amount: string;
};

function niceMax(value: number): number {
    if (value <= 0) {
        return 1;
    }

    const padded = value * 1.2;
    const exponent = Math.floor(Math.log10(padded));
    const fraction = padded / 10 ** exponent;
    const nice =
        fraction <= 1
            ? 1
            : fraction <= 2
              ? 2
              : fraction <= 2.5
                ? 2.5
                : fraction <= 5
                  ? 5
                  : 10;

    return nice * 10 ** exponent;
}

function formatAxis(value: number): string {
    if (value === 0) {
        return '₱0';
    }

    const abs = Math.abs(value);
    const scaled =
        abs >= 1_000_000
            ? value / 1_000_000
            : abs >= 1_000
              ? value / 1_000
              : value;
    const suffix = abs >= 1_000_000 ? 'M' : abs >= 1_000 ? 'K' : '';
    const rounded = Math.round(scaled * 10) / 10;
    const text = Number.isInteger(rounded)
        ? String(rounded)
        : rounded.toFixed(1);

    return `₱${text}${suffix}`;
}

function labelIndexes(count: number): number[] {
    if (count <= 8) {
        return Array.from({ length: count }, (_, index) => index);
    }

    const step = Math.ceil((count - 1) / 5);
    const indexes: number[] = [];

    for (let index = 0; index < count; index += step) {
        indexes.push(index);
    }

    if (indexes[indexes.length - 1] !== count - 1) {
        indexes.push(count - 1);
    }

    return indexes;
}

function smoothPath(points: { x: number; y: number }[]): string {
    const first = points[0];

    if (!first) {
        return '';
    }

    if (points.length === 1) {
        return `M ${first.x} ${first.y}`;
    }

    let path = `M ${first.x} ${first.y}`;

    for (let index = 0; index < points.length - 1; index++) {
        const previous = points[index - 1] ?? points[index];
        const current = points[index];
        const next = points[index + 1];
        const after = points[index + 2] ?? next;

        if (!previous || !current || !next || !after) {
            continue;
        }

        const tension = 0.2;
        const cp1x = current.x + (next.x - previous.x) * tension;
        const cp1y = current.y + (next.y - previous.y) * tension;
        const cp2x = next.x - (after.x - current.x) * tension;
        const cp2y = next.y - (after.y - current.y) * tension;
        path += ` C ${cp1x} ${cp1y}, ${cp2x} ${cp2y}, ${next.x} ${next.y}`;
    }

    return path;
}

export function ApprovedAreaChart({ points }: { points: SeriesPoint[] }) {
    const gradientId = useId();
    const [active, setActive] = useState<number | null>(
        points.length > 0 ? points.length - 1 : null,
    );
    const width = 640;
    const height = 300;
    const pad = { top: 16, right: 12, bottom: 28, left: 48 };
    const innerW = width - pad.left - pad.right;
    const innerH = height - pad.top - pad.bottom;
    const amounts = points.map((point) => Number(point.amount));
    const max = niceMax(Math.max(0, ...amounts));
    const coords = points.map((point, index) => {
        const x =
            pad.left +
            (points.length <= 1
                ? innerW / 2
                : (index / (points.length - 1)) * innerW);
        const y = pad.top + innerH - (Number(point.amount) / max) * innerH;

        return { x, y };
    });
    const line = smoothPath(coords);
    const first = coords[0];
    const last = coords[coords.length - 1];
    const area =
        line && first && last
            ? `${line} L ${last.x} ${pad.top + innerH} L ${first.x} ${pad.top + innerH} Z`
            : '';
    const ticks = [0, 0.25, 0.5, 0.75, 1];
    const labels = new Set(labelIndexes(points.length));
    const selected = active !== null ? points[active] : undefined;
    const selectedCoord = active !== null ? coords[active] : undefined;

    if (points.length === 0) {
        return (
            <p className="mt-4 text-[13px] text-zinc-500">
                No approved or released intakes in this range.
            </p>
        );
    }

    return (
        <div className="relative mt-4 h-[220px] sm:h-[300px]">
            <svg
                viewBox={`0 0 ${width} ${height}`}
                className="size-full"
                role="img"
                aria-label="Assistance amount approved and released"
            >
                <defs>
                    <linearGradient id={gradientId} x1="0" y1="0" x2="0" y2="1">
                        <stop
                            offset="0%"
                            stopColor="#1F64E0"
                            stopOpacity="0.18"
                        />
                        <stop
                            offset="100%"
                            stopColor="#1F64E0"
                            stopOpacity="0"
                        />
                    </linearGradient>
                </defs>
                {ticks.map((tick) => {
                    const y = pad.top + innerH - tick * innerH;

                    return (
                        <g key={tick}>
                            <line
                                x1={pad.left}
                                x2={width - pad.right}
                                y1={y}
                                y2={y}
                                stroke="#f1f1f3"
                            />
                            <text
                                x={pad.left - 8}
                                y={y + 4}
                                textAnchor="end"
                                fill="#71717a"
                                fontSize="11"
                            >
                                {formatAxis(max * tick)}
                            </text>
                        </g>
                    );
                })}
                {area && <path d={area} fill={`url(#${gradientId})`} />}
                {line && (
                    <path
                        d={line}
                        fill="none"
                        stroke="#1F64E0"
                        strokeWidth="2"
                    />
                )}
                {coords.map((coord, index) => {
                    const point = points[index];

                    if (!point || !labels.has(index)) {
                        return null;
                    }

                    return (
                        <text
                            key={`${point.month}-${point.year}-${index}`}
                            x={coord.x}
                            y={height - 8}
                            textAnchor="middle"
                            fill="#71717a"
                            fontSize="11"
                        >
                            {point.month}
                        </text>
                    );
                })}
                {selectedCoord && (
                    <>
                        <line
                            x1={selectedCoord.x}
                            x2={selectedCoord.x}
                            y1={pad.top}
                            y2={pad.top + innerH}
                            stroke="#e4e4e7"
                        />
                        <circle
                            cx={selectedCoord.x}
                            cy={selectedCoord.y}
                            r="4.5"
                            fill="#fff"
                            stroke="#1F64E0"
                            strokeWidth="2"
                        />
                    </>
                )}
                {coords.map((coord, index) => (
                    <rect
                        key={index}
                        x={coord.x - innerW / Math.max(points.length, 1) / 2}
                        y={pad.top}
                        width={innerW / Math.max(points.length, 1)}
                        height={innerH}
                        fill="transparent"
                        onMouseEnter={() => setActive(index)}
                        onFocus={() => setActive(index)}
                    />
                ))}
            </svg>
            <ul className="sr-only">
                {points.map((point) => (
                    <li key={`${point.month}-${point.year}`}>
                        {point.month} {point.year}:{' '}
                        {formatPesoTrim(point.amount)} approved and released
                    </li>
                ))}
            </ul>
            {selected && selectedCoord && (
                <div
                    className="pointer-events-none absolute top-2 z-10 -translate-x-1/2 rounded-md border border-zinc-200 bg-white px-2.5 py-1.5 text-xs shadow-sm"
                    style={{
                        left: `${Math.min(88, Math.max(12, (selectedCoord.x / width) * 100))}%`,
                    }}
                >
                    <p className="font-semibold text-zinc-900">
                        {selected.month} {selected.year}
                    </p>
                    <p className="tnum text-zinc-600">
                        Approved and released: {formatPesoTrim(selected.amount)}
                    </p>
                </div>
            )}
        </div>
    );
}

export function IntakeDonut({
    slices,
    total,
    count,
}: {
    slices: { name: string; share: number; color: string }[];
    total: string;
    count: number;
}) {
    const radius = 58;
    const circumference = 2 * Math.PI * radius;
    const nonZero = slices.filter((slice) => slice.share > 0).length;
    let offset = 0;

    return (
        <div className="relative mx-auto mt-3 size-[168px]">
            <svg
                viewBox="0 0 168 168"
                className="size-full"
                role="img"
                aria-label="Assistance amount by intake type"
            >
                <g transform="rotate(-90 84 84)">
                    {nonZero === 0 ? (
                        <circle
                            cx="84"
                            cy="84"
                            r={radius}
                            fill="none"
                            stroke="#e4e4e7"
                            strokeWidth="16"
                        />
                    ) : (
                        slices.map((slice) => {
                            const gap = nonZero > 1 ? 3 : 0;
                            const length = Math.max(
                                slice.share * circumference - gap,
                                0,
                            );
                            const dashOffset = -offset;
                            offset += slice.share * circumference;

                            if (length <= 0) {
                                return null;
                            }

                            return (
                                <circle
                                    key={slice.name}
                                    cx="84"
                                    cy="84"
                                    r={radius}
                                    fill="none"
                                    stroke={slice.color}
                                    strokeWidth="16"
                                    strokeLinecap="butt"
                                    strokeDasharray={`${length} ${circumference - length}`}
                                    strokeDashoffset={dashOffset}
                                />
                            );
                        })
                    )}
                </g>
            </svg>
            <div className="pointer-events-none absolute inset-0 grid place-items-center text-center">
                <div>
                    <p className="tnum text-lg font-semibold tracking-tight">
                        {formatPesoCompact(total)}
                    </p>
                    <p className="text-[11px] text-zinc-500">
                        {count.toLocaleString('en-PH')}{' '}
                        {count === 1 ? 'intake' : 'intakes'}
                    </p>
                </div>
            </div>
        </div>
    );
}
