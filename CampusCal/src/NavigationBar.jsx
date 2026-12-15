import { useState } from "react";
import "./NavigationBar.css";
import site from "./site.json";
import logo from "./assets/jeff.jpg";

function MenuToggle({ isOpen, onToggle }) {
    return (
        <button
            className="navbar-toggle"
            onClick={onToggle}
            aria-expanded={isOpen}
            aria-label="Toggle navigation menu"
        >
            <span className="bar"></span>
            <span className="bar"></span>
            <span className="bar"></span>
        </button>
    );
}

// badges: a number to show next to a page's link, e.g. unread notifications (T6)
function NavLinks({ pages, current, onNavigate, lastLink, isOpen, badges }) {
    return (
        <ul className={`navbar-links ${isOpen ? "active" : ""}`}>
            {pages.map((page) => (
                <li key={page.id}>
                    <button
                        className={current === page.id ? "nav-link current" : "nav-link"}
                        onClick={() => onNavigate(page.id)}
                    >
                        {page.label}
                        {badges[page.id] > 0 && (
                            <span className="nav-badge">{badges[page.id]}</span>
                        )}
                    </button>
                </li>
            ))}
            <li>
                <button className="nav-link" onClick={lastLink.onClick}>
                    {lastLink.label}
                </button>
            </li>
        </ul>
    );
}

function Navigation({ user, current, onNavigate, onLogout, badges = {} }) {
    const [isOpen, setIsOpen] = useState(false);
    const visitorPages = [
        { id: "welcome", label: "Home" },
        { id: "settings", label: "Settings" },
    ];
    const pages = user ? site[user.role] : visitorPages;
    const go = (id) => {
        setIsOpen(false);
        onNavigate(id);
    };

    const lastLink = user
        ? { label: "Log out", onClick: onLogout }
        : { label: "Log in", onClick: () => go("login") };

    return (
        <nav className="navbar" role="navigation" aria-label="Main Navigation">
            <div className="navbar-brand">
                <a href="./">
                    <img src={logo} alt="JeffQuant" className="navbar-logo" />
                </a>
            </div>

            <MenuToggle isOpen={isOpen} onToggle={() => setIsOpen(!isOpen)} />
            <NavLinks
                pages={pages}
                current={current}
                onNavigate={go}
                isOpen={isOpen}
                lastLink={lastLink}
                badges={badges}
            />
            {user && <span className="navbar-user">{user.name}</span>}
        </nav>
    );
}

export default Navigation;
