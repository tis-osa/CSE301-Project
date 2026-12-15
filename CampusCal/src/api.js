// Every call of PHP API is here

// Sends one request and returns the parsed JSON; throws an Error with .status and .data.
async function request(method, path, body) {
    const response = await fetch("api" + path, {
        method,
        credentials: "same-origin",
        // the custom header blocks cross-site requests (CSRF defence, see api/src/Request.php)
        headers: { "Content-Type": "application/json", "X-Requested-With": "jeffquant" },
        body: body === undefined ? undefined : JSON.stringify(body),
    });
    const text = await response.text();
    const data = text ? JSON.parse(text) : null;
    if (!response.ok) {
        const error = new Error((data && data.error) || "Something went wrong");
        error.status = response.status;
        error.data = data;
        throw error;
    }
    return data;
}

// Turns {from: "2026-12-01", q: ""} into "from=2026-12-01", leaving out empty filters
function toQuery(params) {
    const used = Object.entries(params).filter(([, value]) => value);
    return new URLSearchParams(used).toString();
}

export const api = {
    me: () => request("GET", "/me"),
    login: (email, password) => request("POST", "/login", { email, password }),
    logout: () => request("POST", "/logout"),
    roleHome: (role) => request("GET", `/${role}/home`),
    categories: () => request("GET", "/categories"),
    searchEvents: (filters) => request("GET", "/events?" + toQuery(filters)),
    eventPreview: () => request("GET", "/events/preview"),
    getEvent: (id) => request("GET", `/events/${id}`),
    // T3: organizers manage their events (admins may edit or cancel any event)
    venues: () => request("GET", "/venues"),
    myEvents: () => request("GET", "/my-events"),
    createEvent: (event) => request("POST", "/events", event),
    updateEvent: (id, event) => request("PUT", `/events/${id}`, event),
    cancelEvent: (id) => request("POST", `/events/${id}/cancel`),
    // T6: a student's calendar (US-04) and notifications (US-05)
    myCalendar: () => request("GET", "/my-calendar"),
    saveEvent: (id) => request("POST", `/events/${id}/save`),
    removeSaved: (id) => request("DELETE", `/events/${id}/save`),
    notifications: () => request("GET", "/notifications"),
    readNotifications: () => request("POST", "/notifications/read"),
    // T7: Manage waitlist (PB-02)
    eventWaitlist: (id) => request("GET", `/events/${id}/waitlist`),
    // T8: how many students saved the organizer's events (US-08)
    interestReport: () => request("GET", "/reports/interest"),
    // T5: publishing and admin approval (PB-01)
    submitEvent: (id) => request("POST", `/events/${id}/submit`),
    withdrawEvent: (id) => request("POST", `/events/${id}/withdraw`),
    approvals: () => request("GET", "/approvals"),
    approveEvent: (id) => request("POST", `/events/${id}/approve`),
    rejectEvent: (id, comment) => request("POST", `/events/${id}/reject`, { comment }),
};
