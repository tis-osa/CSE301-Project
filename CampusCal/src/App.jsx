import { useEffect, useState } from "react";
import "./App.css";
import { api } from "./api.js";
import Footer from "./Footer.jsx";
import Navigation from "./NavigationBar.jsx";
import Home from "./pages/Home.jsx";
import Login from "./pages/Login.jsx";
import RoleHome from "./pages/RoleHome.jsx";

function CurrentPage({ page, user, onLogin, onNavigate }) {
    if (user) {
        return <RoleHome user={user} />;
    }
    if (page === "login") {
        return <Login onLogin={onLogin} />;
    }
    return <Home onLoginClick={() => onNavigate("login")} />;
}

function App() {
    const [user, setUser] = useState(undefined);
    const [page, setPage] = useState("welcome");
    useEffect(() => {
        api.me()
            .then((result) => setUser(result.user))
            .catch(() => setUser(null));
    }, []);
    const login = (loggedIn) => {
        setUser(loggedIn);
        setPage("home");
    };
    const logout = async () => {
        await api.logout();
        setUser(null);
        setPage("welcome");
    };
    if (user === undefined) {
        return <p className="App">Loading...</p>;
    }
    return (
        <>
            <Navigation user={user} current={page} onNavigate={setPage} onLogout={logout} />
            <main className="App">
                <CurrentPage page={page} user={user} onLogin={login} onNavigate={setPage} />
            </main>
            <Footer />
        </>
    );
}

export default App;
