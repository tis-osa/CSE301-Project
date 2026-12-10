function Home({ onLoginClick }) {
    return (
        <section className="page narrow">
            <h1>Never miss a campus event</h1>
            <p>
                JeffQuant puts every approved event on one calendar. Search by date or category,
                save the ones you like and get a reminder the day before. (Event features arrive in
                the next tasks; this version covers logging in.)
            </p>
            <p className="space">
                <button className="btn primary" onClick={onLoginClick}>
                    Log in
                </button>
            </p>
        </section>
    );
}

export default Home;
