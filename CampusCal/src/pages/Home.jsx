import { useEffect, useState } from "react";
import { api } from "../api.js";
import browseImage from "../assets/preview/browse.webp";
import eventImage from "../assets/preview/event.webp";
import homeImage from "../assets/preview/home.webp";
import { categoryStyle, formatDate } from "../format.js";

const EXAMPLES = [
    [browseImage, "Every approved event on one calendar, coloured by category"],
    [eventImage, "Open an event to see where and when, then save it"],
    [homeImage, "Your start page: a clock with today's events round the edge"],
];

// Visitors only get a preview: the next 3 events, without venue or details
function Preview({ onLoginClick }) {
    const [events, setEvents] = useState([]);
    useEffect(() => {
        api.eventPreview()
            .then(setEvents)
            .catch(() => setEvents([]));
    }, []);
    return (
        <div className="card upnext enter" style={{ animationDelay: "120ms" }}>
            <h2>Coming up next</h2>
            {events.map((e) => (
                <p key={`${e.date}${e.startTime}${e.title}`} className="list-row">
                    <span
                        className="dot"
                        style={{ background: categoryStyle(e.category).background }}
                    />
                    <span>
                        <b>{e.title}</b>
                        <br />
                        <span className="meta">
                            {formatDate(e.date)} · {e.startTime}
                        </span>
                    </span>
                </p>
            ))}
            <button className="btn" onClick={onLoginClick}>
                Log in to see all events →
            </button>
        </div>
    );
}

// Example pictures of the app, so visitors can see it before logging in
function Examples() {
    return (
        <section className="examples">
            <h2>A look inside</h2>
            <div className="shots">
                {EXAMPLES.map(([src, caption], i) => (
                    <figure
                        key={src}
                        className="enter"
                        style={{ animationDelay: `${200 + i * 100}ms` }}
                    >
                        <img src={src} alt={`Example: ${caption}`} loading="lazy" />
                        <figcaption>{caption}</figcaption>
                    </figure>
                ))}
            </div>
        </section>
    );
}

// The welcome page for visitors
function Home({ onLoginClick }) {
    return (
        <section className="page">
            <div className="hero">
                <div className="enter">
                    <h1>Never miss a campus event</h1>
                    <p className="lead">
                        JeffQuant puts every approved event on one calendar. Search by date or
                        category, open an event for its details, and plan your week.
                    </p>
                    <div className="actions">
                        <button className="btn primary" onClick={onLoginClick}>
                            Browse events
                        </button>
                        <button className="btn" onClick={onLoginClick}>
                            Log in
                        </button>
                    </div>
                </div>
                <Preview onLoginClick={onLoginClick} />
            </div>
            <Examples />
        </section>
    );
}

export default Home;
