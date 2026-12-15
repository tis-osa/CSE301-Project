import { useState } from "react";
import { DEFAULT_SETTINGS, loadSettings, saveSettings } from "../theme.js";

const THEMES = [
    ["system", "System"],
    ["light", "Light"],
    ["dark", "Dark"],
];

function Setting({ title, labelId, help, children }) {
    return (
        <div className="setting">
            <div>
                <b id={labelId}>{title}</b>
                <p className="meta">{help}</p>
            </div>
            {children}
        </div>
    );
}

// Theme and animations, saved in this browser and used on every page. Open to everyone
function Settings() {
    const [settings, setSettings] = useState(loadSettings);
    const update = (change) => {
        const next = { ...settings, ...change };
        saveSettings(next);
        setSettings(next);
    };
    return (
        <section className="page narrow">
            <h1>Settings</h1>
            <div className="card settings enter">
                <Setting title="Theme" help="System follows your computer's light or dark mode.">
                    <div className="seg" role="group" aria-label="Theme">
                        {THEMES.map(([id, label]) => (
                            <button
                                key={id}
                                aria-pressed={settings.theme === id}
                                onClick={() => update({ theme: id })}
                            >
                                {label}
                            </button>
                        ))}
                    </div>
                </Setting>
                <Setting
                    title="Reduce animations"
                    labelId="motion-label"
                    help="Turns off the hover pops and sliding transitions."
                >
                    <button
                        className="switch"
                        role="switch"
                        aria-checked={settings.reduceMotion}
                        aria-labelledby="motion-label"
                        onClick={() => update({ reduceMotion: !settings.reduceMotion })}
                    />
                </Setting>
                <Setting title="Reset" help="Go back to the default settings.">
                    <button className="btn" onClick={() => update(DEFAULT_SETTINGS)}>
                        Reset settings
                    </button>
                </Setting>
            </div>
            <p className="hint">Settings are saved in this browser and apply to every page.</p>
        </section>
    );
}

export default Settings;
