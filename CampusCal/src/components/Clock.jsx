import { useEffect, useState } from "react";
import { categoryStyle } from "../format.js";

const C = 100; // centre of the 200 x 200 face

function minutes(time) {
    const [h, m] = time.split(":").map(Number);
    return h * 60 + m;
}

// A point on the face: 0 degrees is 12 o'clock, going clockwise
function point(degrees, radius) {
    const rad = ((degrees - 90) * Math.PI) / 180;
    return [C + radius * Math.cos(rad), C + radius * Math.sin(rad)];
}

// The coloured band for one event, from its start to its end (12 hours = once round)
function arc(event, radius) {
    const start = (minutes(event.startTime) % 720) / 2;
    const sweep = Math.min((minutes(event.endTime) - minutes(event.startTime)) / 2, 359.9);
    const [x1, y1] = point(start, radius);
    const [x2, y2] = point(start + sweep, radius);
    return `M ${x1} ${y1} A ${radius} ${radius} 0 ${sweep > 180 ? 1 : 0} 1 ${x2} ${y2}`;
}

function Hand({ degrees, length, width, colour = "var(--ink)" }) {
    const [x, y] = point(degrees, length);
    return (
        <line
            x1={C}
            y1={C}
            x2={x}
            y2={y}
            stroke={colour}
            strokeWidth={width}
            strokeLinecap="round"
        />
    );
}

function Face() {
    return Array.from({ length: 60 }, (_, i) => {
        const big = i % 5 === 0;
        const [x1, y1] = point(i * 6, big ? 72 : 76);
        const [x2, y2] = point(i * 6, 82);
        return (
            <line
                key={i}
                x1={x1}
                y1={y1}
                x2={x2}
                y2={y2}
                stroke={big ? "var(--ink)" : "var(--sub)"}
                strokeWidth={big ? 2.5 : 1}
            />
        );
    });
}

function Numbers() {
    return [12, 3, 6, 9].map((n) => {
        const [x, y] = point(n * 30, 60);
        return (
            <text
                key={n}
                x={x}
                y={y}
                textAnchor="middle"
                dominantBaseline="central"
                className="clock-n"
            >
                {n}
            </text>
        );
    });
}

function useNow() {
    const [now, setNow] = useState(() => new Date());
    useEffect(() => {
        const timer = setInterval(() => setNow(new Date()), 1000);
        return () => clearInterval(timer);
    }, []);
    return now;
}

// An analogue clock that ticks every second. Today's events are coloured bands round the edge
function Clock({ events }) {
    const now = useNow();
    const s = now.getSeconds();
    const m = now.getMinutes() + s / 60;
    const h = (now.getHours() % 12) + m / 60;
    const label = now.toLocaleTimeString("en-GB", { hour: "2-digit", minute: "2-digit" });
    return (
        <svg className="clock" viewBox="0 0 200 200" role="img" aria-label={`Clock: ${label}`}>
            <circle cx={C} cy={C} r="96" className="clock-face" />
            {events.map((event) => (
                <path
                    key={event.id}
                    d={arc(event, 89)}
                    stroke={categoryStyle(event.category).background}
                    strokeWidth="9"
                    fill="none"
                    strokeLinecap="round"
                />
            ))}
            <Face />
            <Numbers />
            <Hand degrees={h * 30} length={44} width={5} />
            <Hand degrees={m * 6} length={66} width={3} />
            <Hand degrees={s * 6} length={74} width={1.5} colour="var(--brand)" />
            <circle cx={C} cy={C} r="4" fill="var(--brand)" />
        </svg>
    );
}

export default Clock;
