function Home({ onLoginClick }) {
    return (
        <section className="page narrow">
            <h1 className="enter">Never miss a campus event</h1>
            <p className="lead enter">
                JeffQuant puts every approved event on one calendar. Search by date or category,
                save the ones you like, and get a reminder 24 hours before.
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
