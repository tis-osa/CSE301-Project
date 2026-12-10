import "./App.css";
import Footer from "./Footer.jsx";
import { useAppState } from "./hooks/useAppState.js";
import Navigation from "./NavigationBar.jsx";
import Browse from "./pages/Browse.jsx";
import EventDetails from "./pages/EventDetails.jsx";
import Home from "./pages/Home.jsx";
import Login from "./pages/Login.jsx";
import RoleHome from "./pages/RoleHome.jsx";

// The pages a logged-in user can see. The server still checks the role on every request
function UserPage({ page, user, eventId, onNavigate, onOpenEvent }) {
    if (page === "browse") {
        return <Browse onOpenEvent={onOpenEvent} />;
    }
    if (page === "event") {
        return <EventDetails eventId={eventId} onBack={() => onNavigate("browse")} />;
    }
    return <RoleHome user={user} />;
}

// Visitors see the welcome or login page; logged-in users see their pages
function CurrentPage({ page, user, onLogin, onNavigate, eventId, onOpenEvent }) {
    if (user) {
        const props = { page, user, eventId, onNavigate, onOpenEvent };
        return <UserPage {...props} />;
    }
    if (page === "login") {
        return <Login onLogin={onLogin} />;
    }
    return <Home onLoginClick={() => onNavigate("login")} />;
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
                <CurrentPage
                    page={app.page}
                    user={app.user}
                    onLogin={app.login}
                    onNavigate={app.setPage}
                    eventId={app.eventId}
                    onOpenEvent={app.openEvent}
                />
            </main>
            <Footer />
        </>
    );
}

export default App;
