import { useEffect, useState } from "react";
import { api } from "../api.js";
import StatusPill from "../components/StatusPill.jsx";

// One row per event: its date, status and number of saves (AC1). Nobody saved it shows 0 (AC2)
function EventTable({ events }) {
    return (
        <table className="report">
            <thead>
                <tr>
                    <th>Event</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Saves</th>
                </tr>
            </thead>
            <tbody>
                {events.map((event) => (
                    <tr key={event.id}>
                        <td>{event.title}</td>
                        <td>{event.date}</td>
                        <td>
                            <StatusPill status={event.status} />
                        </td>
                        <td className="number">{event.saves}</td>
                    </tr>
                ))}
            </tbody>
        </table>
    );
}

// Saves made on each day, as bars scaled to the busiest day
function DayBars({ days }) {
    const most = Math.max(1, ...days.map((day) => day.saves));
    return (
        <ul className="bars">
            {days.map((day) => (
                <li key={day.day}>
                    <span className="meta">{day.day}</span>
                    <span className="bar" style={{ width: `${(day.saves / most) * 100}%` }} />
                    <span className="number">{day.saves}</span>
                </li>
            ))}
        </ul>
    );
}

// US-08 (T8): how many students saved my events, per event and per day
function Reports() {
    const [report, setReport] = useState(null);
    const [error, setError] = useState("");
    useEffect(() => {
        api.interestReport()
            .then(setReport)
            .catch((err) => setError(err.message));
    }, []);
    return (
        <section className="page">
            <h2>Interest report</h2>
            {error && (
                <p className="error" role="alert">
                    {error}
                </p>
            )}
            {report && report.events.length === 0 && (
                <p className="notice">No published events yet. Drafts are not counted.</p>
            )}
            {report && report.events.length > 0 && (
                <>
                    <p>
                        Total saves: <b>{report.total}</b>
                    </p>
                    <div className="card table-scroll">
                        <EventTable events={report.events} />
                    </div>
                    <h3>Saves per day</h3>
                    {report.days.length === 0 ? (
                        <p className="notice">Nobody has saved your events yet.</p>
                    ) : (
                        <DayBars days={report.days} />
                    )}
                </>
            )}
        </section>
    );
}

export default Reports;
