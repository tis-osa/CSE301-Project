// Every call of PHP API is here

/** Sends one request and returns the parsed JSON; throws an Error with .status and .data. */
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

export const api = {
    me: () => request("GET", "/me"),
    login: (email, password) => request("POST", "/login", { email, password }),
    logout: () => request("POST", "/logout"),
    roleHome: (role) => request("GET", `/${role}/home`),
};
