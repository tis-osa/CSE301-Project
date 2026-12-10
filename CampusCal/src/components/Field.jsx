function Field({ label, className, children }) {
    return (
        <label className={className}>
            {label}
            {children}
        </label>
    );
}

export default Field;
