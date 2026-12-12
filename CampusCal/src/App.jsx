import "./App.css";
import Footer from "./Footer.jsx";
import { useAppState } from "./hooks/useAppState.js";
import Navigation from "./NavigationBar.jsx";
import Browse from "./pages/Browse.jsx";
import EventDetails from "./pages/EventDetails.jsx";
import EventForm from "./pages/EventForm.jsx";
import Home from "./pages/Home.jsx";
import Login from "./pages/Login.jsx";
import MyEvents from "./pages/MyEvents.jsx";
import RoleHome from "./pages/RoleHome.jsx";

// The pages a logged-in user can see. The server still checks the role on every request
function UserPage({ app }) {
    const { page, user, eventId, setPage } = app;
    // after saving an event, organizers go back to My events and admins to Browse
    const afterSave = () => setPage(user.role === "organizer" ? "my-events" : "browse");
    if (page === "browse") {
        return <Browse onOpenEvent={app.openEvent} />;
    }
    if (page === "event") {
        const back = () => setPage("browse");
        return <EventDetails eventId={eventId} user={user} onBack={back} onEdit={app.editEvent} />;
    }
    if (page === "my-events") {
        return <MyEvents onEdit={app.editEvent} />;
    }
    if (page === "event-form") {
        return <EventForm event={app.editing} onDone={afterSave} />;
    }
    return <RoleHome user={user} />;
}

// Visitors see the welcome or login page; logged-in users see their pages
function CurrentPage({ app }) {
    if (app.user) {
        return <UserPage app={app} />;
    }
    if (app.page === "login") {
        return <Login onLogin={app.login} />;
    }
    return <Home onLoginClick={() => app.setPage("login")} />;
}

function App() {
    const app = useAppState();
    if (app.user === undefined) {
        return <p className="App">Loading...</p>;
    }
    return (
        <>
            <Navigation
                user={app.user}
                current={app.page}
                onNavigate={app.setPage}
                onLogout={app.logout}
            />
            <main className="App">
                <CurrentPage app={app} />
            </main>
            <Footer />
        </>
    );
}

export default App;
