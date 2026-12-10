import { useEffect, useState } from "react";
import { api } from "../api.js";

const ROLE_NAME = { student: "Student", organizer: "Organizer", admin: "Admin" };

// US-01 AC1
function RoleHome({ user }) {
    const [page, setPage] = useState(null);
    const [error, setError] = useState("");
    useEffect(() => {
        api.roleHome(user.role)
            .then(setPage)
            .catch((err) => setError(err.message));
    }, [user.role]);
    if (error) {
        return (
            <p className="error" role="alert">
                {error}
            </p>
        );
    }
    return (
        <section className="page narrow">
            <p className="role-badge">{ROLE_NAME[user.role]} view</p>
            <h2>{page ? page.welcome : "Loading..."}</h2>
            {page && <p>{page.next}</p>}
        </section>
    );
}

export default RoleHome;
